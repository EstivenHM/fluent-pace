(function () {
    'use strict';

    var STUDENT_KEY_STORAGE = 'fp_student_ai_key_v1';
    var STUDENT_PROVIDER_STORAGE = 'fp_student_ai_provider_v1';
    var STUDENT_GROQ_MODEL_STORAGE = 'fp_student_ai_groq_model_v1';
    var DEFAULT_GEMINI_MODEL = 'gemini-3.8-flash';
    var DEFAULT_GROQ_MODEL = 'openai/gpt-oss-120b';

    function stripJsonFences(text) {
        return String(text || '')
            .trim()
            .replace(/^```json\s*/i, '')
            .replace(/^```\s*/i, '')
            .replace(/\s*```$/i, '')
            .trim();
    }

    async function callGemini(apiKey, prompt, opts) {
        var options = (opts && typeof opts === 'object') ? opts : {};
        var model = (options.model && String(options.model).trim())
            ? String(options.model).trim()
            : DEFAULT_GEMINI_MODEL;
        var temperature = typeof options.temperature === 'number' ? options.temperature : 0.4;
        var expectJson = options.json !== false;

        var endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
            + encodeURIComponent(model)
            + ':generateContent?key='
            + encodeURIComponent(apiKey);

        var generationConfig = {
            temperature: temperature
        };
        if (expectJson) {
            generationConfig.responseMimeType = 'application/json';
        }

        var bodyObj = {
            contents: [{ parts: [{ text: String(prompt || '') }] }],
            generationConfig: generationConfig
        };
        if (options.system && String(options.system).trim() !== '') {
            bodyObj.systemInstruction = {
                parts: [{ text: String(options.system).trim() }]
            };
        }

        var response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(bodyObj)
        });

        var payload = await response.json();
        if (!response.ok) {
            var errMsg = (payload && payload.error && payload.error.message)
                ? payload.error.message
                : 'Error de Gemini API (' + response.status + ')';
            throw new Error(errMsg);
        }

        var text = payload
            && payload.candidates
            && payload.candidates[0]
            && payload.candidates[0].content
            && payload.candidates[0].content.parts
            && payload.candidates[0].content.parts[0]
            && payload.candidates[0].content.parts[0].text;

        if (!text) {
            throw new Error(expectJson ? 'Gemini no devolvió contenido JSON.' : 'Gemini no devolvió respuesta.');
        }

        if (!expectJson) {
            return String(text).trim();
        }

        return JSON.parse(stripJsonFences(text));
    }

    async function fetchGroqModels(apiKey) {
        var response = await fetch('https://api.groq.com/openai/v1/models', {
            method: 'GET',
            headers: {
                'Authorization': 'Bearer ' + apiKey
            }
        });

        var payload = await response.json();
        if (!response.ok) {
            var errMsg = (payload && payload.error && payload.error.message)
                ? payload.error.message
                : 'Error al consultar modelos de Groq (' + response.status + ')';
            throw new Error(errMsg);
        }

        var items = (payload && Array.isArray(payload.data)) ? payload.data : [];
        return items
            .map(function (item) { return item && item.id ? String(item.id) : ''; })
            .filter(function (id) {
                if (!id) {
                    return false;
                }
                return !/(whisper|tts|playai|audio|speech|transcrib)/i.test(id);
            })
            .sort();
    }

    async function callGroq(apiKey, prompt, modelId, opts) {
        var options = (opts && typeof opts === 'object') ? opts : {};
        var selectedModel = (modelId && String(modelId).trim())
            ? String(modelId).trim()
            : ((options.model && String(options.model).trim()) ? String(options.model).trim() : DEFAULT_GROQ_MODEL);
        var temperature = typeof options.temperature === 'number' ? options.temperature : 0.4;
        var expectJson = options.json !== false;

        var messages = [];
        if (options.system && String(options.system).trim() !== '') {
            messages.push({ role: 'system', content: String(options.system).trim() });
        } else if (expectJson) {
            messages.push({ role: 'system', content: 'Return strictly valid JSON matching the requested schema.' });
        }
        messages.push({ role: 'user', content: String(prompt || '') });

        var bodyObj = {
            model: selectedModel,
            temperature: temperature,
            messages: messages
        };
        if (expectJson) {
            bodyObj.response_format = { type: 'json_object' };
        }

        var response = await fetch('https://api.groq.com/openai/v1/chat/completions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + apiKey
            },
            body: JSON.stringify(bodyObj)
        });

        var payload = await response.json();
        if (!response.ok) {
            var errMsg = (payload && payload.error && payload.error.message)
                ? payload.error.message
                : 'Error de Groq API (' + response.status + ')';
            throw new Error(errMsg);
        }

        var text = payload
            && payload.choices
            && payload.choices[0]
            && payload.choices[0].message
            && payload.choices[0].message.content;

        if (!text) {
            throw new Error(expectJson ? 'Groq no devolvió contenido JSON.' : 'Groq no devolvió respuesta.');
        }

        if (!expectJson) {
            return String(text).trim();
        }

        return JSON.parse(stripJsonFences(text));
    }

    function getStudentConfig() {
        var provider = 'gemini';
        var apiKey = '';
        var groqModel = DEFAULT_GROQ_MODEL;

        try {
            var savedProvider = localStorage.getItem(STUDENT_PROVIDER_STORAGE);
            if (savedProvider === 'groq' || savedProvider === 'gemini') {
                provider = savedProvider;
            }
            var savedKey = localStorage.getItem(STUDENT_KEY_STORAGE);
            if (savedKey) {
                apiKey = String(savedKey).trim();
            }
            var savedGroqModel = localStorage.getItem(STUDENT_GROQ_MODEL_STORAGE);
            if (savedGroqModel && String(savedGroqModel).trim() !== '') {
                groqModel = String(savedGroqModel).trim();
            }
        } catch (err) {
            // Ignore storage restrictions
        }

        return {
            provider: provider,
            apiKey: apiKey,
            groqModel: groqModel
        };
    }

    function getProxyConfig() {
        var node = document.getElementById('fp-ai-proxy-config');
        if (!node) {
            return null;
        }
        try {
            var parsed = JSON.parse(node.textContent || '{}');
            if (parsed && typeof parsed.proxyUrl === 'string' && parsed.proxyUrl.trim() !== '') {
                return {
                    proxyUrl: parsed.proxyUrl.trim(),
                    token: typeof parsed.token === 'string' ? parsed.token.trim() : ''
                };
            }
        } catch (err) {
            // Ignore malformed proxy config
        }
        return null;
    }

    async function callProxy(proxyCfg, prompt, opts) {
        var options = (opts && typeof opts === 'object') ? opts : {};
        var expectJson = options.json !== false;
        var temperature = typeof options.temperature === 'number' ? options.temperature : 0.4;
        var bodyObj = {
            prompt: String(prompt || ''),
            system: options.system ? String(options.system).trim() : '',
            temperature: temperature,
            json: expectJson
        };

        var headers = { 'Content-Type': 'application/json' };
        if (proxyCfg.token) {
            headers['X-FP-Token'] = proxyCfg.token;
        }

        var attempt = 0;
        var maxAttempts = 2;
        while (attempt < maxAttempts) {
            attempt += 1;
            var response = await fetch(proxyCfg.proxyUrl, {
                method: 'POST',
                headers: headers,
                body: JSON.stringify(bodyObj)
            });

            var payload = await response.json().catch(function () { return {}; });
            if (response.status === 429 && attempt < maxAttempts) {
                await new Promise(function (resolve) { setTimeout(resolve, 2500); });
                continue;
            }

            if (!response.ok || !payload || !payload.ok) {
                var errMsg = (payload && payload.error)
                    ? String(payload.error)
                    : 'Error del servicio de IA (' + response.status + ')';
                throw new Error(errMsg);
            }

            var text = String(payload.text || '').trim();
            if (!text) {
                throw new Error('El servicio de IA devolvió una respuesta vacía.');
            }
            if (!expectJson) {
                return text;
            }
            return JSON.parse(stripJsonFences(text));
        }

        throw new Error('El servicio de IA está saturado. Intenta de nuevo en unos segundos.');
    }

    function hasStudentKey() {
        if (getProxyConfig() !== null) {
            return true;
        }
        return getStudentConfig().apiKey !== '';
    }

    function saveStudentConfig(config) {
        var cfg = (config && typeof config === 'object') ? config : {};
        var provider = cfg.provider === 'groq' ? 'groq' : 'gemini';
        var apiKey = typeof cfg.apiKey === 'string' ? cfg.apiKey.trim() : '';
        var groqModel = (typeof cfg.groqModel === 'string' && cfg.groqModel.trim() !== '')
            ? cfg.groqModel.trim()
            : DEFAULT_GROQ_MODEL;

        try {
            localStorage.setItem(STUDENT_PROVIDER_STORAGE, provider);
            if (apiKey !== '') {
                localStorage.setItem(STUDENT_KEY_STORAGE, apiKey);
            } else {
                localStorage.removeItem(STUDENT_KEY_STORAGE);
            }
            localStorage.setItem(STUDENT_GROQ_MODEL_STORAGE, groqModel);
        } catch (err) {
            throw new Error('No se pudo guardar la configuración en localStorage.');
        }

        return {
            provider: provider,
            apiKey: apiKey,
            groqModel: groqModel
        };
    }

    function clearStudentConfig() {
        try {
            localStorage.removeItem(STUDENT_KEY_STORAGE);
            localStorage.removeItem(STUDENT_PROVIDER_STORAGE);
            localStorage.removeItem(STUDENT_GROQ_MODEL_STORAGE);
        } catch (err) {
            // Ignore storage restrictions
        }
    }

    async function generate(prompt, opts) {
        var options = (opts && typeof opts === 'object') ? opts : {};
        var explicitKey = (options.apiKey && String(options.apiKey).trim())
            ? String(options.apiKey).trim()
            : '';

        if (!explicitKey) {
            var proxyCfg = getProxyConfig();
            if (proxyCfg !== null) {
                return callProxy(proxyCfg, prompt, options);
            }
        }

        var student = getStudentConfig();
        var apiKey = explicitKey || student.apiKey;
        var provider = (options.provider && String(options.provider).trim())
            ? String(options.provider).trim().toLowerCase()
            : student.provider;

        if (!apiKey) {
            throw new Error('Las herramientas de IA no están habilitadas para tu cuenta en este momento.');
        }

        if (provider === 'groq') {
            var groqModel = (options.model && String(options.model).trim())
                ? String(options.model).trim()
                : student.groqModel;
            return callGroq(apiKey, prompt, groqModel, options);
        }

        return callGemini(apiKey, prompt, options);
    }

    window.FluentPace = window.FluentPace || {};
    window.FluentPace.ai = {
        DEFAULT_GEMINI_MODEL: DEFAULT_GEMINI_MODEL,
        DEFAULT_GROQ_MODEL: DEFAULT_GROQ_MODEL,
        stripJsonFences: stripJsonFences,
        callGemini: callGemini,
        callGroq: callGroq,
        fetchGroqModels: fetchGroqModels,
        getStudentConfig: getStudentConfig,
        hasStudentKey: hasStudentKey,
        saveStudentConfig: saveStudentConfig,
        clearStudentConfig: clearStudentConfig,
        generate: generate
    };
})();
