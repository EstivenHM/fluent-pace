(function () {
    'use strict';

    var STORAGE_PROVIDER_KEY = 'fp_admin_ai_provider';
    var STORAGE_API_KEY = 'fp_admin_ai_key';
    var STORAGE_GROQ_MODEL_KEY = 'fp_admin_groq_model';
    var DEFAULT_GROQ_MODEL = 'openai/gpt-oss-120b';
    var DEFAULT_EXERCISE_COUNT = 10;

    var FALLBACK_TEMPLATE = {
        key: 'classic',
        label: 'Clásica (10 ejercicios · 5 tipos × 2)',
        description: 'Estructura clásica de 10 ejercicios repartidos entre los 5 tipos base.',
        allowedKinds: ['lesson'],
        exerciseCount: 10,
        typeMix: {
            multiple_choice: [0, 10],
            fill_blanks: [0, 10],
            sentence_builder: [0, 10],
            flashcard: [0, 10],
            listening_speaking: [0, 10]
        },
        minDistinctTypes: 1,
        promptGuidance: 'Include EXACTLY 10 varied exercises in the "exercises" array covering all 5 types listed above (2 of each type: multiple_choice, fill_blanks, sentence_builder, flashcard, listening_speaking), progressing from easier to more challenging.'
    };

    var SAMPLE_THEORY = {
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
    };

    function cloneObject(obj) {
        return JSON.parse(JSON.stringify(obj));
    }

    function parseExerciseRegistry() {
        var node = document.getElementById('fp-admin-exercise-registry');
        var raw = {};
        if (node) {
            try {
                raw = JSON.parse(node.textContent || '{}');
            } catch (err) {
                raw = {};
            }
        }

        var types = Array.isArray(raw.types) ? raw.types : [];
        var templates = Array.isArray(raw.templates) && raw.templates.length > 0
            ? raw.templates
            : [FALLBACK_TEMPLATE];
        var kinds = (raw.kinds && typeof raw.kinds === 'object') ? raw.kinds : {};

        var typesByKey = {};
        types.forEach(function (t) {
            if (t && t.key) {
                typesByKey[t.key] = t;
            }
        });

        var templatesByKey = {};
        templates.forEach(function (tpl) {
            if (tpl && tpl.key) {
                templatesByKey[tpl.key] = tpl;
            }
        });

        return {
            types: types,
            typesByKey: typesByKey,
            templates: templates,
            templatesByKey: templatesByKey,
            kinds: kinds
        };
    }

    function getAllowedTypesForTemplate(template, registry) {
        var tpl = template || FALLBACK_TEMPLATE;
        var mix = (tpl.typeMix && typeof tpl.typeMix === 'object') ? tpl.typeMix : {};
        if (Object.prototype.hasOwnProperty.call(mix, '*')) {
            return registry.types.slice();
        }
        return registry.types.filter(function (typeObj) {
            return Object.prototype.hasOwnProperty.call(mix, typeObj.key);
        });
    }

    function buildSampleLesson(template, registry) {
        var tpl = template || FALLBACK_TEMPLATE;
        var targetCount = Number(tpl.exerciseCount) || DEFAULT_EXERCISE_COUNT;
        var mix = (tpl.typeMix && typeof tpl.typeMix === 'object') ? tpl.typeMix : {};
        var allowedTypes = getAllowedTypesForTemplate(tpl, registry);
        var wildcardRange = Array.isArray(mix['*']) ? mix['*'] : null;

        var exercises = [];
        var counts = {};

        function maxForType(key) {
            if (Array.isArray(mix[key]) && typeof mix[key][1] === 'number') {
                return mix[key][1];
            }
            if (wildcardRange && typeof wildcardRange[1] === 'number') {
                return wildcardRange[1];
            }
            return targetCount;
        }

        // First satisfy explicit minimums
        allowedTypes.forEach(function (typeObj) {
            var range = mix[typeObj.key];
            var min = (Array.isArray(range) && typeof range[0] === 'number') ? range[0] : 0;
            for (var i = 0; i < min && exercises.length < targetCount; i++) {
                if (typeObj.sample) {
                    exercises.push(cloneObject(typeObj.sample));
                    counts[typeObj.key] = (counts[typeObj.key] || 0) + 1;
                }
            }
        });

        // Fill remaining slots round-robin respecting max per type
        var guard = 0;
        while (exercises.length < targetCount && allowedTypes.length > 0 && guard < targetCount * 5) {
            var addedInPass = false;
            for (var idx = 0; idx < allowedTypes.length && exercises.length < targetCount; idx++) {
                var t = allowedTypes[idx];
                var current = counts[t.key] || 0;
                if (current < maxForType(t.key) && t.sample) {
                    exercises.push(cloneObject(t.sample));
                    counts[t.key] = current + 1;
                    addedInPass = true;
                }
            }
            if (!addedInPass) {
                break;
            }
            guard++;
        }

        return {
            meta: {
                template: tpl.key
            },
            theory: cloneObject(SAMPLE_THEORY),
            exercises: exercises
        };
    }

    function buildAiPrompt(level, topic, existingTitles, kind, template, registry) {
        var tpl = template || FALLBACK_TEMPLATE;
        var requiredCount = Number(tpl.exerciseCount) || DEFAULT_EXERCISE_COUNT;
        var allowedTypes = getAllowedTypesForTemplate(tpl, registry);
        var kindMeta = (registry.kinds && registry.kinds[kind]) ? registry.kinds[kind] : null;
        var kindDescriptor = kind === 'checkpoint'
            ? 'CEFR level ' + level + ' checkpoint exam'
            : (kind === 'placement'
                ? 'CEFR placement test (covering ' + level + ')'
                : (kind === 'story'
                    ? 'CEFR level ' + level + ' graded story lesson'
                    : 'CEFR level ' + level + ' lesson'));

        var topicInstruction;
        if (topic) {
            topicInstruction = 'Topic: "' + topic + '".';
        } else {
            var avoidList = Array.isArray(existingTitles) && existingTitles.length > 0
                ? 'Existing content in this level (DO NOT repeat these topics): ' + existingTitles.join('; ') + '.'
                : 'No lessons exist in this level yet; start with a foundational topic.';
            topicInstruction = [
                'The administrator did not specify a topic.',
                'Choose the next logical, essential CEFR level ' + level + ' grammar or practical vocabulary topic for Spanish-speaking learners.',
                avoidList
            ].join(' ');
        }

        var schemaLines = allowedTypes.map(function (t, i) {
            var comma = i < allowedTypes.length - 1 ? ',' : '';
            return '      ' + t.promptSchema + comma;
        });

        var ruleLines = allowedTypes
            .filter(function (t) { return t.promptRules && String(t.promptRules).trim() !== ''; })
            .map(function (t) { return '- ' + t.key + ': ' + t.promptRules; });

        var lines = [
            'You are an expert English teacher creating a ' + kindDescriptor + ' for Spanish speakers.',
            kindMeta && kindMeta.description ? ('Content type: ' + kindMeta.label + ' — ' + kindMeta.description) : '',
            topicInstruction,
            'Return ONLY valid JSON (no markdown fences) with this exact structure:',
            '{',
            '  "title": "Short Spanish lesson title (max 80 chars)",',
            '  "summary": "One-sentence Spanish summary (max 160 chars)",',
            '  "slug": "lowercase-kebab-case-slug",',
            '  "content": {',
            '    "meta": { "template": "' + tpl.key + '" },',
            '    "theory": {',
            '      "intro": "Clear Spanish explanation (2-3 sentences)",',
            '      "key_rules": ["Rule 1 in Spanish", "Rule 2 in Spanish", "Rule 3 in Spanish"],',
            '      "examples": [{"en": "English sentence", "es": "Spanish translation"}],',
            '      "vocabulary": ["word1", "word2", "word3", "word4"]',
            '    },',
            '    "exercises": ['
        ].filter(Boolean);

        lines = lines.concat(schemaLines);
        lines.push('    ]');
        lines.push('  }');
        lines.push('}');

        if (tpl.promptGuidance) {
            lines.push(tpl.promptGuidance);
        } else {
            lines.push('Include EXACTLY ' + requiredCount + ' varied exercises in the "exercises" array, progressing from easier to more challenging.');
        }

        if (ruleLines.length > 0) {
            lines.push('Exercise rules:');
            lines = lines.concat(ruleLines);
        }

        return lines.join('\n');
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
        if (window.FluentPace && window.FluentPace.ai && typeof window.FluentPace.ai.stripJsonFences === 'function') {
            return window.FluentPace.ai.stripJsonFences(text);
        }
        return String(text || '')
            .trim()
            .replace(/^```json\s*/i, '')
            .replace(/^```\s*/i, '')
            .replace(/\s*```$/i, '')
            .trim();
    }

    async function callGemini(apiKey, prompt) {
        if (window.FluentPace && window.FluentPace.ai && typeof window.FluentPace.ai.callGemini === 'function') {
            return window.FluentPace.ai.callGemini(apiKey, prompt);
        }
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
        if (window.FluentPace && window.FluentPace.ai && typeof window.FluentPace.ai.fetchGroqModels === 'function') {
            return window.FluentPace.ai.fetchGroqModels(apiKey);
        }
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
        if (window.FluentPace && window.FluentPace.ai && typeof window.FluentPace.ai.callGroq === 'function') {
            return window.FluentPace.ai.callGroq(apiKey, prompt, modelId);
        }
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

    function extractExerciseSummary(ex) {
        if (!ex || typeof ex !== 'object') {
            return '';
        }
        var text = ex.prompt || ex.sentence || ex.translation || ex.word || ex.phrase || ex.source || ex.passage || '';
        if (!text && Array.isArray(ex.pair) && ex.pair.length >= 2) {
            text = ex.pair[0] + ' / ' + ex.pair[1];
        }
        if (!text && Array.isArray(ex.pairs) && ex.pairs.length > 0) {
            text = ex.pairs.length + ' parejas';
        }
        if (!text && Array.isArray(ex.lines) && ex.lines.length > 0) {
            text = ex.lines.length + ' líneas de diálogo';
        }
        text = String(text || '');
        return text.length > 110 ? text.slice(0, 107) + '...' : text;
    }

    function renderPreview(previewBox, rawJson, activeTemplate, registry) {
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

        var jsonTemplateKey = (content.meta && typeof content.meta.template === 'string' && content.meta.template.trim() !== '')
            ? content.meta.template.trim()
            : null;
        var resolvedTemplate = (jsonTemplateKey && registry && registry.templatesByKey[jsonTemplateKey])
            ? registry.templatesByKey[jsonTemplateKey]
            : (activeTemplate || FALLBACK_TEMPLATE);
        var requiredCount = Number(resolvedTemplate.exerciseCount) || DEFAULT_EXERCISE_COUNT;
        var typeMix = (resolvedTemplate.typeMix && typeof resolvedTemplate.typeMix === 'object') ? resolvedTemplate.typeMix : {};
        var wildcardRange = Array.isArray(typeMix['*']) ? typeMix['*'] : null;
        var typesByKey = (registry && registry.typesByKey) ? registry.typesByKey : {};

        var validationErrors = [];
        if (jsonTemplateKey && registry && !registry.templatesByKey[jsonTemplateKey]) {
            validationErrors.push('Plantilla desconocida o deshabilitada en content.meta.template: "' + jsonTemplateKey + '".');
        }
        if (exercises.length !== requiredCount) {
            validationErrors.push('La plantilla "' + resolvedTemplate.label + '" requiere exactamente ' + requiredCount + ' ejercicios (hay ' + exercises.length + ').');
        }

        var typeCounts = {};
        exercises.forEach(function (ex, idx) {
            var typeKey = ex && ex.type ? String(ex.type) : '';
            if (!typeKey || (Object.keys(typesByKey).length > 0 && !typesByKey[typeKey])) {
                validationErrors.push('Ejercicio #' + (idx + 1) + ' tiene un tipo no registrado o deshabilitado: "' + (typeKey || '?') + '".');
                return;
            }
            typeCounts[typeKey] = (typeCounts[typeKey] || 0) + 1;
        });

        Object.keys(typeCounts).forEach(function (typeKey) {
            var count = typeCounts[typeKey];
            if (Array.isArray(typeMix[typeKey])) {
                var max = Number(typeMix[typeKey][1]);
                if (!isNaN(max) && count > max) {
                    validationErrors.push('Demasiados ejercicios de tipo "' + typeKey + '" (' + count + ', máximo ' + max + ').');
                }
            } else if (wildcardRange) {
                var wMax = Number(wildcardRange[1]);
                if (!isNaN(wMax) && count > wMax) {
                    validationErrors.push('Demasiados ejercicios de tipo "' + typeKey + '" (' + count + ', máximo ' + wMax + ').');
                }
            } else if (Object.keys(typeMix).length > 0) {
                validationErrors.push('El tipo "' + typeKey + '" no está permitido en la plantilla "' + resolvedTemplate.label + '".');
            }
        });

        Object.keys(typeMix).forEach(function (typeKey) {
            if (typeKey === '*' || !Array.isArray(typeMix[typeKey])) {
                return;
            }
            var min = Number(typeMix[typeKey][0]) || 0;
            var actual = typeCounts[typeKey] || 0;
            if (actual < min) {
                validationErrors.push('Se requieren al menos ' + min + ' ejercicio(s) de tipo "' + typeKey + '" (hay ' + actual + ').');
            }
        });

        var minDistinct = Number(resolvedTemplate.minDistinctTypes) || 1;
        if (Object.keys(typeCounts).length < minDistinct) {
            validationErrors.push('La plantilla requiere al menos ' + minDistinct + ' tipos distintos (hay ' + Object.keys(typeCounts).length + ').');
        }

        var isValid = validationErrors.length === 0;
        var heading = document.createElement('strong');
        heading.textContent = isValid
            ? 'Vista previa válida (' + exercises.length + ' ejercicios · plantilla: ' + resolvedTemplate.label + ')'
            : 'Revisar antes de guardar (' + exercises.length + ' de ' + requiredCount + ' ejercicios)';
        previewBox.appendChild(heading);

        if (!isValid) {
            var errList = document.createElement('ul');
            errList.style.margin = '0.35rem 0 0';
            errList.style.paddingLeft = '1.2rem';
            validationErrors.forEach(function (msg) {
                var errItem = document.createElement('li');
                errItem.textContent = msg;
                errList.appendChild(errItem);
            });
            previewBox.appendChild(errList);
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
            var typeKey = ex && ex.type ? String(ex.type) : '?';
            var typeLabel = (typesByKey[typeKey] && typesByKey[typeKey].label) ? typesByKey[typeKey].label : typeKey;
            var summary = extractExerciseSummary(ex);
            li.textContent = '#' + (idx + 1) + ' [' + typeLabel + '] ' + summary;
            list.appendChild(li);
        });

        previewBox.appendChild(list);
        return isValid;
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
        var aiKind = root.querySelector('[data-ai-kind]');
        var aiKindHint = root.querySelector('[data-ai-kind-hint]');
        var aiTemplate = root.querySelector('[data-ai-template]');
        var aiTemplateHint = root.querySelector('[data-ai-template-hint]');
        var aiLevel = root.querySelector('[data-ai-level]');
        var aiLevelHint = root.querySelector('[data-ai-level-hint]');
        var aiTopic = root.querySelector('[data-ai-topic]');
        var aiGenerateBtn = root.querySelector('[data-ai-generate]');
        var aiStatus = root.querySelector('[data-ai-status]');

        var importKind = root.querySelector('[data-import-kind]');
        var importTemplate = root.querySelector('[data-import-template]');
        var importLevel = root.querySelector('[data-import-level]');
        var importOrder = root.querySelector('#imp-order');
        var importTitle = root.querySelector('[data-import-title]');
        var importSlug = root.querySelector('[data-import-slug]');
        var importSummary = root.querySelector('[data-import-summary]');
        var importJson = root.querySelector('[data-import-json]');
        var jsonCountLabel = root.querySelector('[data-json-count-label]');
        var cacheTopicInput = root.querySelector('[data-cache-topic-input]');
        var loadSampleBtn = root.querySelector('[data-load-sample]');
        var previewBtn = root.querySelector('[data-preview-json]');
        var previewBox = root.querySelector('[data-json-preview]');

        var registry = parseExerciseRegistry();

        function getSelectedKind() {
            if (importKind && importKind.value) {
                return importKind.value;
            }
            if (aiKind && aiKind.value) {
                return aiKind.value;
            }
            return 'lesson';
        }

        function getTemplatesForKind(kind) {
            return registry.templates.filter(function (tpl) {
                return Array.isArray(tpl.allowedKinds) && tpl.allowedKinds.indexOf(kind) !== -1;
            });
        }

        function getSelectedTemplate() {
            var key = (aiTemplate && aiTemplate.value)
                || (importTemplate && importTemplate.value)
                || 'classic';
            return registry.templatesByKey[key] || registry.templates[0] || FALLBACK_TEMPLATE;
        }

        function updateTemplateHints(template) {
            var tpl = template || FALLBACK_TEMPLATE;
            var count = Number(tpl.exerciseCount) || DEFAULT_EXERCISE_COUNT;
            if (aiTemplateHint) {
                aiTemplateHint.textContent = tpl.description || '';
            }
            if (loadSampleBtn) {
                loadSampleBtn.textContent = 'Cargar plantilla (' + count + ')';
            }
            if (jsonCountLabel) {
                jsonCountLabel.textContent = '';
                jsonCountLabel.appendChild(document.createTextNode('Contenido JSON ('));
                var codeTheory = document.createElement('code');
                codeTheory.textContent = 'theory';
                jsonCountLabel.appendChild(codeTheory);
                jsonCountLabel.appendChild(document.createTextNode(' + exactamente ' + count + ' '));
                var codeEx = document.createElement('code');
                codeEx.textContent = 'exercises';
                jsonCountLabel.appendChild(codeEx);
                jsonCountLabel.appendChild(document.createTextNode(')'));
            }
        }

        function populateTemplateSelect(selectEl, templatesForKind, preferredKey) {
            if (!selectEl) {
                return;
            }
            selectEl.textContent = '';
            if (templatesForKind.length === 0) {
                var emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = 'Sin plantillas activas para este tipo';
                emptyOpt.disabled = true;
                emptyOpt.selected = true;
                selectEl.appendChild(emptyOpt);
                selectEl.disabled = true;
                return;
            }

            selectEl.disabled = false;
            templatesForKind.forEach(function (tpl) {
                var opt = document.createElement('option');
                opt.value = tpl.key;
                opt.textContent = tpl.label;
                selectEl.appendChild(opt);
            });

            var hasPreferred = templatesForKind.some(function (t) { return t.key === preferredKey; });
            selectEl.value = hasPreferred ? preferredKey : templatesForKind[0].key;
        }

        function syncKindAndTemplates(kind, preferredTemplateKey) {
            if (aiKind && aiKind.value !== kind) {
                aiKind.value = kind;
            }
            if (importKind && importKind.value !== kind) {
                importKind.value = kind;
            }
            if (aiKindHint) {
                var meta = registry.kinds && registry.kinds[kind];
                aiKindHint.textContent = meta && meta.description ? meta.description : '';
            }

            var compatible = getTemplatesForKind(kind);
            var desiredKey = preferredTemplateKey || (aiTemplate ? aiTemplate.value : '') || 'classic';
            populateTemplateSelect(aiTemplate, compatible, desiredKey);
            populateTemplateSelect(importTemplate, compatible, desiredKey);

            var activeTpl = compatible.length > 0 ? getSelectedTemplate() : null;
            if (activeTpl) {
                updateTemplateHints(activeTpl);
            } else if (aiTemplateHint) {
                aiTemplateHint.textContent = 'Activa una plantilla compatible con este tipo de contenido para generarlo o importarlo.';
            }
        }

        if (aiKind) {
            aiKind.addEventListener('change', function () {
                syncKindAndTemplates(aiKind.value);
            });
        }
        if (importKind) {
            importKind.addEventListener('change', function () {
                syncKindAndTemplates(importKind.value);
            });
        }
        if (aiTemplate) {
            aiTemplate.addEventListener('change', function () {
                if (importTemplate && importTemplate.value !== aiTemplate.value) {
                    importTemplate.value = aiTemplate.value;
                }
                updateTemplateHints(getSelectedTemplate());
            });
        }
        if (importTemplate) {
            importTemplate.addEventListener('change', function () {
                if (aiTemplate && aiTemplate.value !== importTemplate.value) {
                    aiTemplate.value = importTemplate.value;
                }
                updateTemplateHints(getSelectedTemplate());
            });
        }

        syncKindAndTemplates(getSelectedKind());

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

        function applyGeneratedLesson(data, level, topic, kind, template) {
            var content = (data && data.content && typeof data.content === 'object') ? data.content : data;
            var tpl = template || getSelectedTemplate();

            if (content && typeof content === 'object') {
                if (!content.meta || typeof content.meta !== 'object') {
                    content.meta = {};
                }
                if (!content.meta.template && tpl && tpl.key) {
                    content.meta.template = tpl.key;
                }
            }

            if (kind) {
                syncKindAndTemplates(kind, tpl ? tpl.key : undefined);
            }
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
                renderPreview(previewBox, importJson.value, tpl, registry);
            }
        }

        if (aiGenerateBtn) {
            aiGenerateBtn.addEventListener('click', async function () {
                var level = aiLevel ? aiLevel.value : 'A1';
                var kind = getSelectedKind();
                var compatibleTemplates = getTemplatesForKind(kind);
                if (compatibleTemplates.length === 0) {
                    aiStatus.textContent = 'No hay plantillas habilitadas para el tipo de contenido seleccionado.';
                    return;
                }

                var selectedTemplate = getSelectedTemplate();
                var requiredCount = Number(selectedTemplate.exerciseCount) || DEFAULT_EXERCISE_COUNT;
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
                            topic: topic,
                            template: selectedTemplate.key,
                            lesson_kind: kind
                        });

                        if (cacheResp && cacheResp.cached && cacheResp.data) {
                            applyGeneratedLesson(cacheResp.data, level, topic, kind, selectedTemplate);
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

                    var prompt = buildAiPrompt(level, topic, levelInfo.existing_titles, kind, selectedTemplate, registry);
                    var selectedGroqModel = groqModelSelect ? groqModelSelect.value : DEFAULT_GROQ_MODEL;
                    var generated = provider === 'groq'
                        ? await callGroq(apiKey, prompt, selectedGroqModel)
                        : await callGemini(apiKey, prompt);

                    if (topic && !generated.title) {
                        generated.title = topic;
                    }
                    var resolvedTopic = topic || generated.title || (level + ' auto lesson');
                    applyGeneratedLesson(generated, level, resolvedTopic, kind, selectedTemplate);
                    var generatedContent = (generated && generated.content && typeof generated.content === 'object') ? generated.content : generated;
                    var generatedCount = (generatedContent && Array.isArray(generatedContent.exercises)) ? generatedContent.exercises.length : 0;
                    aiStatus.textContent = generatedCount === requiredCount
                        ? '¡Clase generada con ' + requiredCount + ' ejercicios! Revisa la vista previa abajo y pulsa "Confirmar y guardar lección en MySQL".'
                        : 'La IA generó ' + generatedCount + ' ejercicios en lugar de ' + requiredCount + '. Vuelve a generar o ajusta el JSON antes de guardar.';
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
                var selectedTemplate = getSelectedTemplate();
                var sample = buildSampleLesson(selectedTemplate, registry);
                importJson.value = JSON.stringify(sample, null, 2);
                renderPreview(previewBox, importJson.value, selectedTemplate, registry);
            });
        }

        if (previewBtn && importJson) {
            previewBtn.addEventListener('click', function () {
                renderPreview(previewBox, importJson.value, getSelectedTemplate(), registry);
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
