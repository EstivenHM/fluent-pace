<?php

declare(strict_types=1);

use App\Core\View;

if (!isset($widgets['student_ai_key']) || !is_array($widgets['student_ai_key']) || empty($widgets['student_ai_key']['enabled'])) {
    return;
}
?>
<section class="fp-card" aria-labelledby="student-ai-key-heading" data-student-ai-widget>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
        <div>
            <h2 class="fp-section-title" id="student-ai-key-heading" style="margin-bottom: 0.15rem;">
                Asistente IA personal (opcional)
            </h2>
            <p class="fp-card-text" style="margin: 0;">
                Configura tu propia clave gratuita de Google Gemini o Groq para activar corrección de escritura, roleplay y explicaciones personalizadas.
            </p>
        </div>
        <span class="fp-badge" data-student-ai-badge>Sin configurar</span>
    </div>

    <div
        role="note"
        style="padding: 0.75rem 0.9rem; margin-bottom: 1rem; border-radius: var(--fp-radius); background: var(--fp-surface-muted); border: 1px solid var(--fp-border); font-size: 0.88rem; color: var(--fp-text-muted);"
    >
        <strong style="color: var(--fp-text);">Privacidad:</strong>
        Tu clave API se guarda <strong>únicamente en el almacenamiento local (<code>localStorage</code>) de este navegador</strong> y nunca se envía ni se guarda en el servidor de Fluent Pace. Las consultas salen directamente desde tu navegador hacia el proveedor elegido.
    </div>

    <div class="fp-grid fp-grid-2">
        <div class="fp-form-group">
            <label class="fp-label" for="student-ai-provider">Proveedor de IA</label>
            <select class="fp-select" id="student-ai-provider" data-student-ai-provider>
                <option value="gemini">Google Gemini (clave gratuita en AI Studio)</option>
                <option value="groq">Groq (clave gratuita en console.groq.com)</option>
            </select>
        </div>

        <div class="fp-form-group">
            <label class="fp-label" for="student-ai-key">Tu API Key</label>
            <input
                class="fp-input"
                type="password"
                id="student-ai-key"
                placeholder="Pega tu clave API aquí"
                autocomplete="off"
                spellcheck="false"
                data-student-ai-key
            >
        </div>
    </div>

    <div class="fp-form-group" data-student-ai-groq-wrap hidden>
        <label class="fp-label" for="student-ai-groq-model">Modelo de Groq</label>
        <input
            class="fp-input"
            type="text"
            id="student-ai-groq-model"
            placeholder="openai/gpt-oss-120b"
            autocomplete="off"
            spellcheck="false"
            data-student-ai-groq-model
        >
        <p class="fp-help-text">Puedes dejar el modelo por defecto o escribir otro modelo de texto disponible en tu cuenta de Groq.</p>
    </div>

    <div class="fp-actions" style="align-items: center; gap: 0.65rem; flex-wrap: wrap;">
        <button type="button" class="fp-btn fp-btn-primary fp-btn-sm" data-student-ai-save>
            Guardar en este navegador
        </button>
        <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-student-ai-clear>
            Borrar clave
        </button>
    </div>

    <p class="fp-help-text" role="status" aria-live="polite" style="margin-top: 0.65rem; margin-bottom: 0;" data-student-ai-status></p>
</section>

<script src="<?= View::e(View::asset('js/ai-client.js')) ?>" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('[data-student-ai-widget]');
    if (!root || !window.FluentPace || !window.FluentPace.ai) {
        return;
    }

    var ai = window.FluentPace.ai;
    var providerEl = root.querySelector('[data-student-ai-provider]');
    var keyEl = root.querySelector('[data-student-ai-key]');
    var groqWrap = root.querySelector('[data-student-ai-groq-wrap]');
    var groqModelEl = root.querySelector('[data-student-ai-groq-model]');
    var saveBtn = root.querySelector('[data-student-ai-save]');
    var clearBtn = root.querySelector('[data-student-ai-clear]');
    var statusEl = root.querySelector('[data-student-ai-status]');
    var badgeEl = root.querySelector('[data-student-ai-badge]');

    function syncGroqVisibility() {
        if (groqWrap && providerEl) {
            groqWrap.hidden = providerEl.value !== 'groq';
        }
    }

    function updateBadge(hasKey, provider) {
        if (!badgeEl) {
            return;
        }
        if (hasKey) {
            badgeEl.textContent = 'Activa (' + (provider === 'groq' ? 'Groq' : 'Gemini') + ')';
            badgeEl.className = 'fp-badge fp-badge-accent';
        } else {
            badgeEl.textContent = 'Sin configurar';
            badgeEl.className = 'fp-badge';
        }
    }

    var cfg = ai.getStudentConfig();
    if (providerEl) {
        providerEl.value = cfg.provider;
    }
    if (keyEl) {
        keyEl.value = cfg.apiKey;
    }
    if (groqModelEl) {
        groqModelEl.value = cfg.groqModel || ai.DEFAULT_GROQ_MODEL;
    }
    syncGroqVisibility();
    updateBadge(cfg.apiKey !== '', cfg.provider);
    if (statusEl) {
        statusEl.textContent = cfg.apiKey !== ''
            ? 'Clave cargada desde este navegador.'
            : 'No hay ninguna clave guardada en este navegador.';
    }

    if (providerEl) {
        providerEl.addEventListener('change', syncGroqVisibility);
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var apiKey = keyEl ? keyEl.value.trim() : '';
            var provider = providerEl ? providerEl.value : 'gemini';
            var groqModel = groqModelEl ? groqModelEl.value.trim() : ai.DEFAULT_GROQ_MODEL;

            if (!apiKey) {
                if (statusEl) {
                    statusEl.textContent = 'Ingresa una API Key válida antes de guardar.';
                }
                if (keyEl) {
                    keyEl.focus();
                }
                return;
            }

            try {
                var saved = ai.saveStudentConfig({
                    provider: provider,
                    apiKey: apiKey,
                    groqModel: groqModel
                });
                if (groqModelEl) {
                    groqModelEl.value = saved.groqModel;
                }
                updateBadge(true, saved.provider);
                if (statusEl) {
                    statusEl.textContent = 'Clave guardada únicamente en este navegador.';
                }
            } catch (err) {
                if (statusEl) {
                    statusEl.textContent = err.message || 'No se pudo guardar la clave.';
                }
            }
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            ai.clearStudentConfig();
            if (keyEl) {
                keyEl.value = '';
            }
            if (providerEl) {
                providerEl.value = 'gemini';
            }
            if (groqModelEl) {
                groqModelEl.value = ai.DEFAULT_GROQ_MODEL;
            }
            syncGroqVisibility();
            updateBadge(false, 'gemini');
            if (statusEl) {
                statusEl.textContent = 'Clave eliminada de este navegador.';
            }
        });
    }
});
</script>
