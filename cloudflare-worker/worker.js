/**
 * Fluent Pace — Cloudflare Worker AI Bridge (Groq + Gemini failover)
 *
 * Environment variables / Secrets in Cloudflare Workers:
 *   - GROQ_API_KEY         (Secret, recommended) Free Groq API key
 *   - GEMINI_API_KEY       (Secret, recommended) Free Google AI Studio API key
 *   - AI_PROXY_SECRET      (Secret, recommended) Shared secret matching config/app.php ['ai_proxy_secret']
 *   - ALLOWED_ORIGINS      (Variable) Comma-separated origins, e.g. "https://tu-sitio.infinityfreeapp.com,http://localhost"
 *   - GROQ_MODEL           (Variable, optional) Default: "llama-3.3-70b-versatile"
 *   - GEMINI_MODEL         (Variable, optional) Default: "gemini-3.5-flash-lite"
 *   - DAILY_LIMIT_PER_USER (Variable, optional) Default: "25"
 */

const DEFAULT_GROQ_MODEL = 'llama-3.3-70b-versatile';
const DEFAULT_GEMINI_MODEL = 'gemini-3.5-flash-lite';
const DEFAULT_DAILY_LIMIT = 25;
const BURST_LIMIT_PER_MINUTE = 6;

// In-memory isolate counters (soft rate limit; resets when isolate recycles)
const dailyUsage = new Map();
const minuteUsage = new Map();

function base64UrlToUint8Array(str) {
    const padded = str.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (str.length % 4)) % 4);
    const binary = atob(padded);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }
    return bytes;
}

function uint8ArrayToBase64Url(bytes) {
    let binary = '';
    for (let i = 0; i < bytes.length; i++) {
        binary += String.fromCharCode(bytes[i]);
    }
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

async function verifySignedToken(token, secret) {
    if (!token || typeof token !== 'string') {
        return { ok: false, error: 'Token de acceso IA faltante.' };
    }
    const parts = token.split('.');
    if (parts.length !== 2) {
        return { ok: false, error: 'Token de acceso IA inválido.' };
    }

    const [payloadB64, sigB64] = parts;
    const enc = new TextEncoder();
    const key = await crypto.subtle.importKey(
        'raw',
        enc.encode(secret),
        { name: 'HMAC', hash: 'SHA-256' },
        false,
        ['sign']
    );
    const expectedSig = new Uint8Array(await crypto.subtle.sign('HMAC', key, enc.encode(payloadB64)));
    const expectedB64 = uint8ArrayToBase64Url(expectedSig);

    // Constant-time comparison
    if (expectedB64.length !== sigB64.length) {
        return { ok: false, error: 'Firma de token inválida.' };
    }
    let diff = 0;
    for (let i = 0; i < expectedB64.length; i++) {
        diff |= expectedB64.charCodeAt(i) ^ sigB64.charCodeAt(i);
    }
    if (diff !== 0) {
        return { ok: false, error: 'Firma de token inválida.' };
    }

    let payload;
    try {
        const jsonText = new TextDecoder().decode(base64UrlToUint8Array(payloadB64));
        payload = JSON.parse(jsonText);
    } catch {
        return { ok: false, error: 'Contenido de token inválido.' };
    }

    const now = Math.floor(Date.now() / 1000);
    if (!payload || typeof payload.exp !== 'number' || payload.exp < now) {
        return { ok: false, error: 'Tu sesión de IA expiró. Recarga la página e intenta de nuevo.' };
    }

    return { ok: true, uid: String(payload.uid || 'anon') };
}

function resolveAllowedOrigin(origin, allowedRaw) {
    if (!origin) return null;
    const list = String(allowedRaw || '')
        .split(',')
        .map((s) => s.trim().replace(/\/+$/, ''))
        .filter(Boolean);

    if (list.length === 0) {
        return origin;
    }

    const cleanOrigin = origin.trim().replace(/\/+$/, '');
    if (list.includes('*') || list.includes(cleanOrigin)) {
        return cleanOrigin;
    }
    if (list.includes('http://localhost') && /^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/i.test(cleanOrigin)) {
        return cleanOrigin;
    }
    return null;
}

function corsHeaders(allowedOrigin) {
    const headers = {
        'Access-Control-Allow-Methods': 'POST, OPTIONS',
        'Access-Control-Allow-Headers': 'Content-Type, X-FP-Token',
        'Access-Control-Max-Age': '86400',
        'Vary': 'Origin',
    };
    if (allowedOrigin) {
        headers['Access-Control-Allow-Origin'] = allowedOrigin;
    }
    return headers;
}

function jsonResponse(data, status, allowedOrigin) {
    return new Response(JSON.stringify(data), {
        status,
        headers: {
            'Content-Type': 'application/json; charset=utf-8',
            ...corsHeaders(allowedOrigin),
        },
    });
}

function checkRateLimit(userKey, dailyLimit) {
    const now = Date.now();
    const today = new Date().toISOString().slice(0, 10);
    const minuteBucket = Math.floor(now / 60000);

    const dKey = `${today}:${userKey}`;
    const dCount = (dailyUsage.get(dKey) || 0) + 1;
    if (dCount > dailyLimit) {
        return { ok: false, status: 429, error: `Alcanzaste tu límite diario de ${dailyLimit} consultas de IA. Vuelve mañana.` };
    }

    const mKey = `${minuteBucket}:${userKey}`;
    const mCount = (minuteUsage.get(mKey) || 0) + 1;
    if (mCount > BURST_LIMIT_PER_MINUTE) {
        return { ok: false, status: 429, error: 'Demasiadas consultas seguidas. Espera unos segundos e intenta de nuevo.' };
    }

    dailyUsage.set(dKey, dCount);
    minuteUsage.set(mKey, mCount);

    // Keep maps small
    if (dailyUsage.size > 500) dailyUsage.clear();
    if (minuteUsage.size > 500) minuteUsage.clear();

    return { ok: true };
}

async function callGroq(apiKey, model, { prompt, system, temperature, json }) {
    const messages = [];
    if (system) {
        messages.push({ role: 'system', content: system });
    } else if (json) {
        messages.push({ role: 'system', content: 'Return strictly valid JSON matching the requested schema.' });
    }
    messages.push({ role: 'user', content: prompt });

    const body = {
        model,
        temperature,
        messages,
    };
    if (json) {
        body.response_format = { type: 'json_object' };
    }

    const res = await fetch('https://api.groq.com/openai/v1/chat/completions', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${apiKey}`,
        },
        body: JSON.stringify(body),
    });

    const payload = await res.json().catch(() => ({}));
    if (!res.ok) {
        const msg = payload?.error?.message || `Groq HTTP ${res.status}`;
        const err = new Error(msg);
        err.status = res.status;
        throw err;
    }

    const text = payload?.choices?.[0]?.message?.content;
    if (!text) {
        throw new Error('Groq devolvió una respuesta vacía.');
    }
    return String(text).trim();
}

async function callGemini(apiKey, model, { prompt, system, temperature, json }) {
    const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/${encodeURIComponent(model)}:generateContent?key=${encodeURIComponent(apiKey)}`;
    const generationConfig = { temperature };
    if (json) {
        generationConfig.responseMimeType = 'application/json';
    }

    const body = {
        contents: [{ parts: [{ text: prompt }] }],
        generationConfig,
    };
    if (system) {
        body.systemInstruction = { parts: [{ text: system }] };
    }

    const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });

    const payload = await res.json().catch(() => ({}));
    if (!res.ok) {
        const msg = payload?.error?.message || `Gemini HTTP ${res.status}`;
        const err = new Error(msg);
        err.status = res.status;
        throw err;
    }

    const text = payload?.candidates?.[0]?.content?.parts?.[0]?.text;
    if (!text) {
        throw new Error('Gemini devolvió una respuesta vacía.');
    }
    return String(text).trim();
}

export default {
    async fetch(request, env) {
        const origin = request.headers.get('Origin') || '';
        const allowedOrigin = resolveAllowedOrigin(origin, env.ALLOWED_ORIGINS);

        if (request.method === 'OPTIONS') {
            if (!allowedOrigin) {
                return new Response(null, { status: 403 });
            }
            return new Response(null, { status: 204, headers: corsHeaders(allowedOrigin) });
        }

        if (request.method !== 'POST') {
            return jsonResponse({ ok: false, error: 'Método no permitido.' }, 405, allowedOrigin);
        }

        if (origin && !allowedOrigin) {
            return jsonResponse({ ok: false, error: 'Origen no autorizado.' }, 403, null);
        }

        let userKey = request.headers.get('CF-Connecting-IP') || 'anon';
        if (env.AI_PROXY_SECRET && String(env.AI_PROXY_SECRET).trim() !== '') {
            const token = request.headers.get('X-FP-Token') || '';
            const auth = await verifySignedToken(token, String(env.AI_PROXY_SECRET).trim());
            if (!auth.ok) {
                return jsonResponse({ ok: false, error: auth.error }, 401, allowedOrigin);
            }
            userKey = `u_${auth.uid}`;
        }

        const dailyLimit = Math.max(1, parseInt(String(env.DAILY_LIMIT_PER_USER || DEFAULT_DAILY_LIMIT), 10) || DEFAULT_DAILY_LIMIT);
        const limitCheck = checkRateLimit(userKey, dailyLimit);
        if (!limitCheck.ok) {
            return jsonResponse({ ok: false, error: limitCheck.error }, limitCheck.status, allowedOrigin);
        }

        let body;
        try {
            body = await request.json();
        } catch {
            return jsonResponse({ ok: false, error: 'Cuerpo JSON inválido.' }, 400, allowedOrigin);
        }

        const prompt = typeof body?.prompt === 'string' ? body.prompt.trim() : '';
        if (!prompt || prompt.length > 8000) {
            return jsonResponse({ ok: false, error: 'El prompt es obligatorio y no debe superar 8000 caracteres.' }, 400, allowedOrigin);
        }

        const system = typeof body?.system === 'string' ? body.system.trim().slice(0, 2000) : '';
        const temperature = typeof body?.temperature === 'number' ? Math.max(0, Math.min(1.5, body.temperature)) : 0.4;
        const json = body?.json !== false;

        const groqKey = String(env.GROQ_API_KEY || '').trim();
        const geminiKey = String(env.GEMINI_API_KEY || '').trim();
        const groqModel = String(env.GROQ_MODEL || DEFAULT_GROQ_MODEL).trim();
        const geminiModel = String(env.GEMINI_MODEL || DEFAULT_GEMINI_MODEL).trim();

        if (!groqKey && !geminiKey) {
            return jsonResponse({ ok: false, error: 'El puente IA no tiene ninguna API key configurada.' }, 503, allowedOrigin);
        }

        const reqOpts = { prompt, system, temperature, json };
        let lastError = null;

        // 1. Primary: Groq (fast, 30 RPM / 1000 RPD free)
        if (groqKey) {
            try {
                const text = await callGroq(groqKey, groqModel, reqOpts);
                return jsonResponse({ ok: true, text, provider: 'groq' }, 200, allowedOrigin);
            } catch (err) {
                lastError = err;
            }
        }

        // 2. Automatic Failover: Google Gemini (250k TPM free)
        if (geminiKey) {
            try {
                const text = await callGemini(geminiKey, geminiModel, reqOpts);
                return jsonResponse({ ok: true, text, provider: 'gemini' }, 200, allowedOrigin);
            } catch (err) {
                lastError = err;
            }
        }

        const status = lastError && lastError.status === 429 ? 429 : 502;
        return jsonResponse(
            {
                ok: false,
                error: status === 429
                    ? 'El servicio de IA está saturado en este instante. Intenta de nuevo en unos segundos.'
                    : (lastError?.message || 'Error al consultar el proveedor de IA.'),
            },
            status,
            allowedOrigin
        );
    },
};
