(function () {
    'use strict';

    var STORAGE_PROVIDER_KEY = 'fp_admin_ai_provider';
    var STORAGE_API_KEY = 'fp_admin_ai_key';

    var SAMPLE_LESSON = {
        theory: {
            intro: 'Explicación breve y clara en español sobre el tema de la lección.',
            key_rules: [
                'Regla clave 1 con ejemplo corto.',
                'Regla clave 2 destacando excepciones comunes.'
            ],
            examples: [
                { en: 'Could you open the window, please?', es: '¿Podrías abrir la ventana, por favor?' },
                { en: 'I can help you tomorrow.', es: 'Puedo ayudarte mañana.' }
            ],
            vocabulary: ['polite', 'request', 'ability', 'permission']
        },
        exercises: [
            {
                type: 'multiple_choice',
                prompt: 'Elige la petición más cortés: ___ you pass me the salt?',
                options: ['Could', 'Must', 'Shouldn\'t'],
                answer: 0,
                explanation: 'Could se usa para hacer peticiones amables en inglés.'
            },
            {
                type: 'fill_blanks',
                sentence: 'She ___ speak three languages fluently.',
                accepted_answers: ['can'],
                hint: 'habilidad en presente'
            },
            {
                type: 'sentence_builder',
                translation: '¿Puedo usar tu bolígrafo?',
                tokens: ['Can', 'I', 'use', 'your', 'pen?']
            },
            {
                type: 'flashcard',
                word: 'polite',
                meaning: 'Educado/a, cortés',
                example: 'Always use polite phrases in customer support.'
            },
            {
                type: 'listening_speaking',
                mode: 'both',
                phrase: 'Could you speak a little more slowly?',
                translation: '¿Podrías hablar un poco más despacio?'
            }
        ]
    };

    function buildAiPrompt(level, topic) {
        return [
            'You are an expert English teacher creating a CEFR level ' + level + ' lesson for Spanish speakers.',
            'Topic: "' + topic + '".',
            'Return ONLY valid JSON (no markdown fences) with this exact structure:',
            '{',
            '  "title": "Short Spanish lesson title (max 80 chars)",',
            '  "summary": "One-sentence Spanish summary (max 160 chars)",',
            '  "slug": "lowercase-kebab-case-slug",',
            '  "content": {',
            '    "theory": {',
            '      "intro": "Clear Spanish explanation (2-3 sentences)",',
            '      "key_rules": ["Rule 1 in Spanish", "Rule 2 in Spanish", "Rule 3 in Spanish"],',
            '      "examples": [{"en": "English sentence", "es": "Spanish translation"}],',
            '      "vocabulary": ["word1", "word2", "word3", "word4"]',
            '    },',
            '    "exercises": [',
            '      {"type": "multiple_choice", "prompt": "...", "options": ["...", "...", "..."], "answer": 0, "explanation": "Spanish explanation of WHY it is correct"},',
            '      {"type": "fill_blanks", "sentence": "Sentence with ___ blank.", "accepted_answers": ["word"], "hint": "short Spanish hint"},',
            '      {"type": "sentence_builder", "translation": "Spanish translation", "tokens": ["Word1", "word2", "word3."]},',
            '      {"type": "flashcard", "word": "vocabulary_word", "meaning": "Spanish meaning", "example": "English example sentence."},',
            '      {"type": "listening_speaking", "mode": "both", "phrase": "Natural English phrase.", "translation": "Spanish translation."}',
            '    ]',
            '  }',
            '}',
            'Include 5 to 6 varied exercises covering all 5 types listed above.'
        ].join('\n');
    }

    function stripJsonFences(text) {
        return String(text || '')
            .trim()
            .replace(/^```json\s*/i, '')
            .replace(/^```\s*/i, '')
            .replace(/\s*```$/i, '')
            .trim();
    }

    async function callGemini(apiKey, prompt) {
        var endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='
            + encodeURIComponent(apiKey);

        var response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                contents: [{ parts: [{ text: prompt }] }],
                generationConfig: {
                    responseMimeType: 'application/json',
                    temperature: 0.4
                }
            })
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
            throw new Error('Gemini no devolvió contenido JSON.');
        }

        return JSON.parse(stripJsonFences(text));
    }

    async function callGroq(apiKey, prompt) {
        var response = await fetch('https://api.groq.com/openai/v1/chat/completions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + apiKey
            },
            body: JSON.stringify({
                model: 'llama-3.3-70b-versatile',
                response_format: { type: 'json_object' },
                temperature: 0.4,
                messages: [
                    { role: 'system', content: 'Return strictly valid JSON matching the requested schema.' },
                    { role: 'user', content: prompt }
                ]
            })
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
            throw new Error('Groq no devolvió contenido JSON.');
        }

        return JSON.parse(stripJsonFences(text));
    }

    function renderPreview(previewBox, rawJson) {
        previewBox.hidden = false;
        previewBox.textContent = '';

        var parsed;
        try {
            parsed = JSON.parse(rawJson);
        } catch (err) {
            var errTitle = document.createElement('strong');
            errTitle.textContent = 'JSON inválido: ';
            var errDetail = document.createElement('span');
            errDetail.textContent = err.message;
            previewBox.appendChild(errTitle);
            previewBox.appendChild(errDetail);
            return false;
        }

        var content = (parsed && parsed.content && typeof parsed.content === 'object') ? parsed.content : parsed;
        var theory = content && content.theory;
        var exercises = content && Array.isArray(content.exercises) ? content.exercises : null;

        if (!theory || !theory.intro || !exercises || exercises.length === 0) {
            var warn = document.createElement('p');
            warn.style.margin = '0';
            warn.textContent = 'Faltan campos requeridos: asegúrate de incluir "theory.intro" y al menos un elemento en "exercises".';
            previewBox.appendChild(warn);
            return false;
        }

        var heading = document.createElement('strong');
        heading.textContent = 'Vista previa válida (' + exercises.length + ' ejercicios)';
        previewBox.appendChild(heading);

        var intro = document.createElement('p');
        intro.className = 'fp-card-text';
        intro.style.marginTop = '0.4rem';
        intro.textContent = theory.intro;
        previewBox.appendChild(intro);

        var list = document.createElement('ul');
        list.style.margin = '0.5rem 0 0';
        list.style.paddingLeft = '1.2rem';

        exercises.forEach(function (ex, idx) {
            var li = document.createElement('li');
            var summary = ex.prompt || ex.sentence || ex.translation || ex.word || ex.phrase || '';
            li.textContent = '#' + (idx + 1) + ' [' + (ex.type || '?') + '] ' + summary;
            list.appendChild(li);
        });

        previewBox.appendChild(list);
        return true;
    }

    function initAdminImporter() {
        var root = document.querySelector('[data-admin-importer]');
        if (!root) {
            return;
        }

        var cacheCheckUrl = root.getAttribute('data-cache-check-url') || '';
        var providerSelect = root.querySelector('[data-ai-provider]');
        var keyInput = root.querySelector('[data-ai-key-input]');
        var saveKeyBtn = root.querySelector('[data-ai-save-key]');
        var clearKeyBtn = root.querySelector('[data-ai-clear-key]');
        var keyStatus = root.querySelector('[data-ai-key-status]');
        var aiLevel = root.querySelector('[data-ai-level]');
        var aiTopic = root.querySelector('[data-ai-topic]');
        var aiGenerateBtn = root.querySelector('[data-ai-generate]');
        var aiStatus = root.querySelector('[data-ai-status]');

        var importLevel = root.querySelector('[data-import-level]');
        var importTitle = root.querySelector('[data-import-title]');
        var importSlug = root.querySelector('[data-import-slug]');
        var importSummary = root.querySelector('[data-import-summary]');
        var importJson = root.querySelector('[data-import-json]');
        var cacheTopicInput = root.querySelector('[data-cache-topic-input]');
        var loadSampleBtn = root.querySelector('[data-load-sample]');
        var previewBtn = root.querySelector('[data-preview-json]');
        var previewBox = root.querySelector('[data-json-preview]');

        try {
            var savedProvider = localStorage.getItem(STORAGE_PROVIDER_KEY);
            var savedKey = localStorage.getItem(STORAGE_API_KEY);
            if (savedProvider && providerSelect) {
                providerSelect.value = savedProvider;
            }
            if (savedKey && keyInput) {
                keyInput.value = savedKey;
                keyStatus.textContent = 'Clave cargada desde localStorage.';
            } else if (keyStatus) {
                keyStatus.textContent = 'Sin clave guardada en este navegador.';
            }
        } catch (err) {
            // Ignore localStorage restrictions
        }

        if (saveKeyBtn) {
            saveKeyBtn.addEventListener('click', function () {
                var keyVal = (keyInput.value || '').trim();
                if (!keyVal) {
                    keyStatus.textContent = 'Ingresa una API Key válida antes de guardar.';
                    return;
                }
                try {
                    localStorage.setItem(STORAGE_PROVIDER_KEY, providerSelect.value);
                    localStorage.setItem(STORAGE_API_KEY, keyVal);
                    keyStatus.textContent = 'Clave guardada únicamente en este navegador.';
                } catch (err) {
                    keyStatus.textContent = 'No se pudo acceder a localStorage.';
                }
            });
        }

        if (clearKeyBtn) {
            clearKeyBtn.addEventListener('click', function () {
                keyInput.value = '';
                try {
                    localStorage.removeItem(STORAGE_API_KEY);
                    localStorage.removeItem(STORAGE_PROVIDER_KEY);
                } catch (err) {
                    // Ignore
                }
                keyStatus.textContent = 'Clave eliminada del navegador.';
            });
        }

        function applyGeneratedLesson(data, level, topic) {
            var content = (data && data.content && typeof data.content === 'object') ? data.content : data;

            if (importLevel) {
                importLevel.value = level;
            }
            if (data.title && importTitle) {
                importTitle.value = data.title;
            }
            if (data.summary && importSummary) {
                importSummary.value = data.summary;
            }
            if (data.slug && importSlug) {
                importSlug.value = data.slug;
            }
            if (cacheTopicInput) {
                cacheTopicInput.value = topic;
            }
            if (importJson) {
                importJson.value = JSON.stringify(content, null, 2);
                renderPreview(previewBox, importJson.value);
            }
        }

        if (aiGenerateBtn) {
            aiGenerateBtn.addEventListener('click', async function () {
                var level = aiLevel ? aiLevel.value : 'A1';
                var topic = aiTopic ? (aiTopic.value || '').trim() : '';

                if (!topic) {
                    aiStatus.textContent = 'Escribe un tema para la lección.';
                    aiTopic.focus();
                    return;
                }

                aiGenerateBtn.disabled = true;
                aiStatus.textContent = 'Verificando caché en MySQL...';

                try {
                    var cacheResp = await window.FluentPace.apiPost(cacheCheckUrl, {
                        cefr_level: level,
                        topic: topic
                    });

                    if (cacheResp && cacheResp.cached && cacheResp.data) {
                        applyGeneratedLesson(cacheResp.data, level, topic);
                        aiStatus.textContent = 'Lección recuperada desde caché sin gastar cuota de IA. Revisa y guarda abajo.';
                        return;
                    }

                    var apiKey = (keyInput.value || '').trim();
                    if (!apiKey) {
                        throw new Error('Ingresa tu API Key gratuita de Gemini o Groq para generar la lección.');
                    }

                    var provider = providerSelect ? providerSelect.value : 'gemini';
                    aiStatus.textContent = 'Generando lección con ' + (provider === 'groq' ? 'Groq' : 'Gemini') + ' desde tu navegador...';

                    var prompt = buildAiPrompt(level, topic);
                    var generated = provider === 'groq'
                        ? await callGroq(apiKey, prompt)
                        : await callGemini(apiKey, prompt);

                    applyGeneratedLesson(generated, level, topic);
                    aiStatus.textContent = 'Vista previa lista abajo. Revisa el contenido y pulsa "Confirmar y guardar".';
                } catch (err) {
                    aiStatus.textContent = err.message || 'Error al generar la lección.';
                } finally {
                    aiGenerateBtn.disabled = false;
                }
            });
        }

        if (loadSampleBtn && importJson) {
            loadSampleBtn.addEventListener('click', function () {
                importJson.value = JSON.stringify(SAMPLE_LESSON, null, 2);
                renderPreview(previewBox, importJson.value);
            });
        }

        if (previewBtn && importJson) {
            previewBtn.addEventListener('click', function () {
                renderPreview(previewBox, importJson.value);
            });
        }
    }

    function initDeleteConfirmations() {
        document.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-confirm-delete]');
            if (!btn) {
                return;
            }
            if (!window.confirm('¿Eliminar esta lección permanentemente? También se borrará el progreso asociado en esa lección.')) {
                event.preventDefault();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initAdminImporter();
        initDeleteConfirmations();
    });
})();
