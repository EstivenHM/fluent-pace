(function () {
    'use strict';

    var STORAGE_PROVIDER_KEY = 'fp_admin_ai_provider';
    var STORAGE_API_KEY = 'fp_admin_ai_key';
    var STORAGE_GROQ_MODEL_KEY = 'fp_admin_groq_model';
    var DEFAULT_GROQ_MODEL = 'openai/gpt-oss-120b';
    var REQUIRED_EXERCISES = 10;

    var SAMPLE_LESSON = {
        theory: {
            intro: 'Explicación breve y clara en español sobre el tema de la lección.',
            key_rules: [
                'Regla clave 1 con ejemplo corto.',
                'Regla clave 2 destacando excepciones comunes.',
                'Regla clave 3 sobre uso cortés o contexto cotidiano.'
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
            },
            {
                type: 'multiple_choice',
                prompt: '¿Qué opción expresa permiso formal? ___ I come in?',
                options: ['May', 'Must', 'Would'],
                answer: 0,
                explanation: 'May se emplea para pedir permiso de forma formal.'
            },
            {
                type: 'fill_blanks',
                sentence: '___ you help me carry these boxes, please?',
                accepted_answers: ['Could', 'Would', 'Can'],
                hint: 'petición cortés'
            },
            {
                type: 'sentence_builder',
                translation: '¿Podrías repetir la pregunta, por favor?',
                tokens: ['Could', 'you', 'repeat', 'the', 'question,', 'please?']
            },
            {
                type: 'flashcard',
                word: 'request',
                meaning: 'Petición, solicitud',
                example: 'They sent a polite request by email.'
            },
            {
                type: 'listening_speaking',
                mode: 'both',
                phrase: 'Would you mind closing the door?',
                translation: '¿Te importaría cerrar la puerta?'
            }
        ]
    };

    function buildAiPrompt(level, topic, existingTitles) {
        var topicInstruction;
        if (topic) {
            topicInstruction = 'Topic: "' + topic + '".';
        } else {
            var avoidList = Array.isArray(existingTitles) && existingTitles.length > 0
                ? 'Existing lessons in this level (DO NOT repeat these topics): ' + existingTitles.join('; ') + '.'
                : 'No lessons exist in this level yet; start with a foundational topic.';
            topicInstruction = [
                'The administrator did not specify a topic.',
                'Choose the next logical, essential CEFR level ' + level + ' grammar or practical vocabulary topic for Spanish-speaking learners.',
                avoidList
            ].join(' ');
        }

        return [
            'You are an expert English teacher creating a CEFR level ' + level + ' lesson for Spanish speakers.',
            topicInstruction,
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
            'Include EXACTLY ' + REQUIRED_EXERCISES + ' varied exercises in the "exercises" array covering all 5 types listed above (2 of each type: multiple_choice, fill_blanks, sentence_builder, flashcard, listening_speaking), progressing from easier to more challenging.'
        ].join('\n');
    }

    function normalizeCompare(text) {
        return String(text || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();
    }

    function toSlug(text) {
        return normalizeCompare(text).replace(/\s+/g, '-');
    }

    function findExistingLessonMatch(levelContext, level, candidate) {
        var normCandidate = normalizeCompare(candidate);
        var slugCandidate = toSlug(candidate);
        if (!normCandidate) {
            return null;
        }

        var info = levelContext[level] || { existing_titles: [], existing_slugs: [] };
        var titles = Array.isArray(info.existing_titles) ? info.existing_titles : [];
        var slugs = Array.isArray(info.existing_slugs) ? info.existing_slugs : [];

        for (var i = 0; i < titles.length; i++) {
            if (normalizeCompare(titles[i]) === normCandidate) {
                return titles[i];
            }
        }

        for (var j = 0; j < slugs.length; j++) {
            if (slugs[j] === slugCandidate || slugs[j] === (level.toLowerCase() + '-' + slugCandidate)) {
                return titles[j] || slugs[j];
            }
        }

        return null;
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
        var endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent?key='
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

    async function callGroq(apiKey, prompt, modelId) {
        var selectedModel = (modelId && String(modelId).trim()) ? String(modelId).trim() : DEFAULT_GROQ_MODEL;
        var response = await fetch('https://api.groq.com/openai/v1/chat/completions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + apiKey
            },
            body: JSON.stringify({
                model: selectedModel,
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

        var isValidCount = exercises.length === REQUIRED_EXERCISES;
        var heading = document.createElement('strong');
        heading.textContent = isValidCount
            ? 'Vista previa válida (' + exercises.length + ' ejercicios)'
            : 'Cantidad inválida (' + exercises.length + ' de ' + REQUIRED_EXERCISES + ' ejercicios requeridos)';
        previewBox.appendChild(heading);

        if (!isValidCount) {
            var countWarn = document.createElement('p');
            countWarn.style.margin = '0.35rem 0 0';
            countWarn.textContent = 'Las nuevas lecciones deben tener exactamente ' + REQUIRED_EXERCISES + ' ejercicios antes de guardar en MySQL.';
            previewBox.appendChild(countWarn);
        }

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
        return isValidCount;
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
        var groqModelWrap = root.querySelector('[data-groq-model-wrap]');
        var groqModelSelect = root.querySelector('[data-groq-model]');
        var groqLoadModelsBtn = root.querySelector('[data-groq-load-models]');
        var groqModelStatus = root.querySelector('[data-groq-model-status]');
        var aiLevel = root.querySelector('[data-ai-level]');
        var aiLevelHint = root.querySelector('[data-ai-level-hint]');
        var aiTopic = root.querySelector('[data-ai-topic]');
        var aiGenerateBtn = root.querySelector('[data-ai-generate]');
        var aiStatus = root.querySelector('[data-ai-status]');

        var importLevel = root.querySelector('[data-import-level]');
        var importOrder = root.querySelector('#imp-order');
        var importTitle = root.querySelector('[data-import-title]');
        var importSlug = root.querySelector('[data-import-slug]');
        var importSummary = root.querySelector('[data-import-summary]');
        var importJson = root.querySelector('[data-import-json]');
        var cacheTopicInput = root.querySelector('[data-cache-topic-input]');
        var loadSampleBtn = root.querySelector('[data-load-sample]');
        var previewBtn = root.querySelector('[data-preview-json]');
        var previewBox = root.querySelector('[data-json-preview]');

        var levelContext = {};
        var levelContextNode = document.getElementById('fp-admin-level-context');
        if (levelContextNode) {
            try {
                levelContext = JSON.parse(levelContextNode.textContent || '{}');
            } catch (err) {
                levelContext = {};
            }
        }

        function syncLevelHints(level) {
            var info = levelContext[level] || { next_order: 1, count: 0, existing_titles: [] };
            if (aiLevelHint) {
                aiLevelHint.textContent = 'Clases actuales en ' + level + ': ' + info.count + ' · Siguiente orden sugerido: #' + info.next_order;
            }
            if (importOrder) {
                importOrder.value = String(info.next_order || 1);
            }
        }

        if (aiLevel) {
            syncLevelHints(aiLevel.value);
            aiLevel.addEventListener('change', function () {
                syncLevelHints(aiLevel.value);
                if (importLevel) {
                    importLevel.value = aiLevel.value;
                }
            });
        }

        function toggleGroqModelVisibility() {
            if (!groqModelWrap || !providerSelect) {
                return;
            }
            groqModelWrap.hidden = providerSelect.value !== 'groq';
        }

        function populateGroqModels(modelIds) {
            if (!groqModelSelect) {
                return;
            }
            var list = Array.isArray(modelIds) && modelIds.length > 0 ? modelIds : [DEFAULT_GROQ_MODEL];
            var savedModel = '';
            try {
                savedModel = localStorage.getItem(STORAGE_GROQ_MODEL_KEY) || '';
            } catch (err) {
                savedModel = '';
            }

            groqModelSelect.textContent = '';
            list.forEach(function (id) {
                var option = document.createElement('option');
                option.value = id;
                option.textContent = id;
                groqModelSelect.appendChild(option);
            });

            if (savedModel && list.indexOf(savedModel) !== -1) {
                groqModelSelect.value = savedModel;
            } else if (list.indexOf(DEFAULT_GROQ_MODEL) !== -1) {
                groqModelSelect.value = DEFAULT_GROQ_MODEL;
            } else {
                groqModelSelect.value = list[0];
            }
        }

        async function loadGroqModels(silentIfMissingKey) {
            if (!providerSelect || providerSelect.value !== 'groq') {
                return;
            }
            var apiKey = (keyInput.value || '').trim();
            if (!apiKey) {
                if (!silentIfMissingKey && groqModelStatus) {
                    groqModelStatus.textContent = 'Pega tu API Key de Groq arriba antes de cargar modelos.';
                }
                return;
            }

            if (groqLoadModelsBtn) {
                groqLoadModelsBtn.disabled = true;
            }
            if (groqModelStatus) {
                groqModelStatus.textContent = 'Cargando modelos disponibles desde Groq...';
            }

            try {
                var models = await fetchGroqModels(apiKey);
                if (models.length === 0) {
                    populateGroqModels([DEFAULT_GROQ_MODEL]);
                    if (groqModelStatus) {
                        groqModelStatus.textContent = 'No se encontraron modelos de texto; usando respaldo ' + DEFAULT_GROQ_MODEL + '.';
                    }
                    return;
                }
                populateGroqModels(models);
                if (groqModelStatus) {
                    groqModelStatus.textContent = models.length + ' modelos cargados desde Groq.';
                }
            } catch (err) {
                populateGroqModels([DEFAULT_GROQ_MODEL]);
                if (groqModelStatus) {
                    groqModelStatus.textContent = (err.message || 'No se pudieron cargar modelos.') + ' Usando respaldo: ' + DEFAULT_GROQ_MODEL + '.';
                }
            } finally {
                if (groqLoadModelsBtn) {
                    groqLoadModelsBtn.disabled = false;
                }
            }
        }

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

        toggleGroqModelVisibility();
        if (providerSelect && providerSelect.value === 'groq' && keyInput && (keyInput.value || '').trim() !== '') {
            loadGroqModels(true);
        }

        if (providerSelect) {
            providerSelect.addEventListener('change', function () {
                toggleGroqModelVisibility();
                if (providerSelect.value === 'groq') {
                    loadGroqModels(true);
                }
            });
        }

        if (groqModelSelect) {
            groqModelSelect.addEventListener('change', function () {
                try {
                    localStorage.setItem(STORAGE_GROQ_MODEL_KEY, groqModelSelect.value);
                } catch (err) {
                    // Ignore
                }
            });
        }

        if (groqLoadModelsBtn) {
            groqLoadModelsBtn.addEventListener('click', function () {
                loadGroqModels(false);
            });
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
                if (providerSelect && providerSelect.value === 'groq') {
                    loadGroqModels(false);
                }
            });
        }

        if (clearKeyBtn) {
            clearKeyBtn.addEventListener('click', function () {
                keyInput.value = '';
                try {
                    localStorage.removeItem(STORAGE_API_KEY);
                    localStorage.removeItem(STORAGE_PROVIDER_KEY);
                    localStorage.removeItem(STORAGE_GROQ_MODEL_KEY);
                } catch (err) {
                    // Ignore
                }
                populateGroqModels([DEFAULT_GROQ_MODEL]);
                keyStatus.textContent = 'Clave eliminada del navegador.';
            });
        }

        function applyGeneratedLesson(data, level, topic) {
            var content = (data && data.content && typeof data.content === 'object') ? data.content : data;

            if (importLevel) {
                importLevel.value = level;
            }
            syncLevelHints(level);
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
                var topicFromAi = aiTopic ? (aiTopic.value || '').trim() : '';
                var topicFromTitle = importTitle ? (importTitle.value || '').trim() : '';
                var topic = topicFromAi || topicFromTitle;
                var levelInfo = levelContext[level] || { existing_titles: [], existing_slugs: [] };

                if (topic) {
                    var existingMatch = findExistingLessonMatch(levelContext, level, topic);
                    if (existingMatch) {
                        aiStatus.textContent = 'Ya existe una lección con ese título en ' + level + ' ("' + existingMatch + '"). Usa otro título o déjalo vacío para generar una nueva automáticamente.';
                        return;
                    }
                }

                aiGenerateBtn.disabled = true;

                try {
                    if (topic) {
                        aiStatus.textContent = 'Verificando caché en MySQL...';
                        var cacheResp = await window.FluentPace.apiPost(cacheCheckUrl, {
                            cefr_level: level,
                            topic: topic
                        });

                        if (cacheResp && cacheResp.cached && cacheResp.data) {
                            applyGeneratedLesson(cacheResp.data, level, topic);
                            aiStatus.textContent = 'Lección recuperada desde caché sin gastar cuota de IA. Revisa y guarda abajo.';
                            if (previewBox) {
                                previewBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            }
                            return;
                        }
                    }

                    var apiKey = (keyInput.value || '').trim();
                    if (!apiKey) {
                        throw new Error('Ingresa tu API Key gratuita de Gemini o Groq arriba y pulsa Guardar.');
                    }

                    var provider = providerSelect ? providerSelect.value : 'gemini';
                    aiStatus.textContent = topic
                        ? 'Generando clase para "' + topic + '" con ' + (provider === 'groq' ? 'Groq' : 'Gemini') + '...'
                        : 'Eligiendo el siguiente tema ' + level + ' y generando lección automática...';

                    var prompt = buildAiPrompt(level, topic, levelInfo.existing_titles);
                    var selectedGroqModel = groqModelSelect ? groqModelSelect.value : DEFAULT_GROQ_MODEL;
                    var generated = provider === 'groq'
                        ? await callGroq(apiKey, prompt, selectedGroqModel)
                        : await callGemini(apiKey, prompt);

                    if (topic && !generated.title) {
                        generated.title = topic;
                    }
                    var resolvedTopic = topic || generated.title || (level + ' auto lesson');
                    applyGeneratedLesson(generated, level, resolvedTopic);
                    var generatedContent = (generated && generated.content && typeof generated.content === 'object') ? generated.content : generated;
                    var generatedCount = (generatedContent && Array.isArray(generatedContent.exercises)) ? generatedContent.exercises.length : 0;
                    aiStatus.textContent = generatedCount === REQUIRED_EXERCISES
                        ? '¡Clase generada con ' + REQUIRED_EXERCISES + ' ejercicios! Revisa la vista previa abajo y pulsa "Confirmar y guardar lección en MySQL".'
                        : 'La IA generó ' + generatedCount + ' ejercicios en lugar de ' + REQUIRED_EXERCISES + '. Vuelve a generar o ajusta el JSON antes de guardar.';
                    if (previewBox) {
                        previewBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } catch (err) {
                    aiStatus.textContent = err.message || 'Error al generar la lección.';
                } finally {
                    aiGenerateBtn.disabled = false;
                }
            });
        }

        var importForm = root.querySelector('[data-import-form]');
        if (importForm) {
            importForm.addEventListener('submit', function (event) {
                var hasJson = importJson && (importJson.value || '').trim() !== '';
                if (!hasJson) {
                    event.preventDefault();
                    if (aiStatus) {
                        aiStatus.textContent = 'Primero pulsa "Generar lección automáticamente" (o pega un JSON abajo) antes de guardar.';
                    }
                    if (aiGenerateBtn) {
                        aiGenerateBtn.focus();
                    }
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
