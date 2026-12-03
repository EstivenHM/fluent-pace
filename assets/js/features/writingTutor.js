(function () {
    'use strict';

    var PROMPTS_BY_LEVEL = {
        A1: [
            'Introduce yourself: name, age, country, and what you like to do on weekends.',
            'Describe your daily routine from morning to night in 4–5 simple sentences.',
            'Write about your favorite food and why you like it.'
        ],
        A2: [
            'Tell a short story about your last vacation or a memorable weekend.',
            'Describe your neighborhood and the places you visit every week.',
            'Write about a hobby you enjoy and when you started practicing it.'
        ],
        B1: [
            'Do you prefer working or studying from home or in person? Explain your reasons.',
            'Describe a challenge you overcame recently and what you learned from it.',
            'How has technology changed the way people communicate with friends and family?'
        ],
        B2: [
            'Discuss the advantages and drawbacks of learning a foreign language online.',
            'Should cities invest more in public transportation than in new roads? Support your view.',
            'Reflect on a book, movie, or article that changed your perspective on an important topic.'
        ]
    };

    var LEVEL_GUIDANCE = {
        A1: 'Keep corrections simple, natural, and appropriate for a beginner (basic present/past tenses and everyday words).',
        A2: 'Use clear, everyday English suitable for an elementary learner (common connectors, past/future basics).',
        B1: 'Aim for natural intermediate English with clear cohesion, accurate verb tenses, and idiomatic phrasing.',
        B2: 'Refine precision, collocations, register, and complex sentence structure appropriate for upper-intermediate English.'
    };

    function clearChildren(element) {
        while (element.firstChild) {
            element.removeChild(element.firstChild);
        }
    }

    function countWords(text) {
        var trimmed = String(text || '').trim();
        if (!trimmed) {
            return 0;
        }
        return trimmed.split(/\s+/).length;
    }

    function buildPrompt(level, userText, selectedTopic) {
        var guidance = LEVEL_GUIDANCE[level] || LEVEL_GUIDANCE.A1;
        var lines = [
            'You are a friendly, encouraging English writing tutor for Spanish-speaking students.',
            'Target CEFR level: ' + level + '.',
            'Level guidance: ' + guidance,
            'Evaluate the student paragraph below and return ONLY a valid JSON object with this exact schema:',
            '{',
            '  "corrected_text": "Full corrected English paragraph matching the student intent and CEFR level.",',
            '  "summary_es": "Brief, encouraging feedback summary in Spanish (2-3 sentences).",',
            '  "errors": [',
            '    {',
            '      "original": "exact erroneous fragment from the student text",',
            '      "correction": "corrected English fragment",',
            '      "explanation_es": "clear, concise explanation in Spanish of why this change improves grammar, spelling, or phrasing"',
            '    }',
            '  ],',
            '  "tips_es": ["2 to 4 practical vocabulary or style tips in Spanish tailored to CEFR ' + level + '"]',
            '}',
            'Rules:',
            '- If there are no errors, return an empty array [] for "errors" and congratulate the student in "summary_es".',
            '- Write all explanations, summary, and tips in clear Spanish.',
            '- Keep "corrected_text" in natural English without markdown formatting.'
        ];

        if (selectedTopic) {
            lines.push('Suggested prompt the student responded to: "' + selectedTopic + '"');
        }

        lines.push('Student paragraph:');
        lines.push(userText);

        return lines.join('\n');
    }

    function normalizeResponse(rawResult, ai) {
        var parsed = rawResult;

        if (typeof parsed === 'string') {
            var cleaned = typeof ai.stripJsonFences === 'function'
                ? ai.stripJsonFences(parsed)
                : parsed.trim();
            parsed = JSON.parse(cleaned);
        }

        if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
            throw new Error('La IA devolvió un formato inesperado. Intenta de nuevo.');
        }

        var correctedText = typeof parsed.corrected_text === 'string'
            ? parsed.corrected_text.trim()
            : '';
        var summaryEs = typeof parsed.summary_es === 'string'
            ? parsed.summary_es.trim()
            : '';

        if (!correctedText) {
            throw new Error('La respuesta de la IA no incluyó el texto corregido.');
        }

        var errors = [];
        if (Array.isArray(parsed.errors)) {
            parsed.errors.forEach(function (item) {
                if (!item || typeof item !== 'object') {
                    return;
                }
                var original = typeof item.original === 'string' ? item.original.trim() : '';
                var correction = typeof item.correction === 'string' ? item.correction.trim() : '';
                var explanationEs = typeof item.explanation_es === 'string' ? item.explanation_es.trim() : '';
                if (original || correction || explanationEs) {
                    errors.push({
                        original: original,
                        correction: correction,
                        explanation_es: explanationEs
                    });
                }
            });
        }

        var tipsEs = [];
        if (Array.isArray(parsed.tips_es)) {
            parsed.tips_es.forEach(function (tip) {
                if (typeof tip === 'string' && tip.trim() !== '') {
                    tipsEs.push(tip.trim());
                }
            });
        }

        return {
            corrected_text: correctedText,
            summary_es: summaryEs || 'Revisión completada.',
            errors: errors,
            tips_es: tipsEs
        };
    }

    function initWritingTutor() {
        var root = document.querySelector('[data-writing-tutor]');
        if (!root || !window.FluentPace || !window.FluentPace.ai) {
            return;
        }

        var ai = window.FluentPace.ai;
        var noKeyNotice = root.querySelector('[data-writing-no-key]');
        var levelSelect = root.querySelector('[data-writing-level]');
        var promptsContainer = root.querySelector('[data-writing-prompts]');
        var selectedPromptEl = root.querySelector('[data-writing-selected-prompt]');
        var textarea = root.querySelector('[data-writing-input]');
        var counterEl = root.querySelector('[data-writing-counter]');
        var submitBtn = root.querySelector('[data-writing-submit]');
        var clearBtn = root.querySelector('[data-writing-clear]');
        var statusEl = root.querySelector('[data-writing-status]');
        var resultsSection = root.querySelector('[data-writing-results]');
        var resultLevelBadge = root.querySelector('[data-writing-result-level]');
        var summaryEl = root.querySelector('[data-writing-summary]');
        var correctedEl = root.querySelector('[data-writing-corrected]');
        var speakBtn = root.querySelector('[data-writing-speak]');
        var copyBtn = root.querySelector('[data-writing-copy]');
        var errorsContainer = root.querySelector('[data-writing-errors]');
        var tipsContainer = root.querySelector('[data-writing-tips]');

        var activePrompt = '';
        var lastCorrectedText = '';
        var isSubmitting = false;

        function syncKeyNotice() {
            var hasKey = ai.hasStudentKey();
            if (noKeyNotice) {
                noKeyNotice.hidden = hasKey;
            }
            if (submitBtn && !isSubmitting) {
                submitBtn.disabled = !hasKey;
            }
        }

        function setStatus(message, isError) {
            if (!statusEl) {
                return;
            }
            if (!message) {
                statusEl.hidden = true;
                statusEl.className = '';
                statusEl.textContent = '';
                return;
            }
            statusEl.hidden = false;
            statusEl.className = isError ? 'fp-writing-status-error' : 'fp-help-text';
            statusEl.textContent = message;
        }

        function updateCounter() {
            if (!counterEl || !textarea) {
                return;
            }
            var words = countWords(textarea.value);
            counterEl.textContent = words === 1 ? '1 palabra' : words + ' palabras';
        }

        function renderSelectedPrompt() {
            if (!selectedPromptEl) {
                return;
            }
            if (!activePrompt) {
                selectedPromptEl.hidden = true;
                clearChildren(selectedPromptEl);
                return;
            }
            clearChildren(selectedPromptEl);
            var label = document.createElement('strong');
            label.textContent = 'Tema elegido: ';
            selectedPromptEl.appendChild(label);
            selectedPromptEl.appendChild(document.createTextNode(activePrompt));
            selectedPromptEl.hidden = false;
        }

        function renderSuggestedPrompts(level) {
            if (!promptsContainer) {
                return;
            }
            clearChildren(promptsContainer);
            activePrompt = '';
            renderSelectedPrompt();

            var prompts = PROMPTS_BY_LEVEL[level] || PROMPTS_BY_LEVEL.A1;
            prompts.forEach(function (promptText) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'fp-writing-prompt-chip';
                chip.textContent = promptText;

                chip.addEventListener('click', function () {
                    var isSame = activePrompt === promptText;
                    activePrompt = isSame ? '' : promptText;

                    var allChips = promptsContainer.querySelectorAll('.fp-writing-prompt-chip');
                    allChips.forEach(function (btn) {
                        btn.classList.toggle('is-active', btn === chip && !isSame);
                    });

                    renderSelectedPrompt();
                    if (!isSame && textarea) {
                        textarea.focus();
                    }
                });

                promptsContainer.appendChild(chip);
            });
        }

        function renderResults(data, level) {
            lastCorrectedText = data.corrected_text;

            if (resultLevelBadge) {
                resultLevelBadge.textContent = 'Nivel ' + level;
            }
            if (summaryEl) {
                summaryEl.textContent = data.summary_es;
            }
            if (correctedEl) {
                correctedEl.textContent = data.corrected_text;
            }
            if (speakBtn) {
                var canSpeak = Boolean(window.FluentPace && window.FluentPace.speech && typeof window.FluentPace.speech.speak === 'function');
                speakBtn.hidden = !canSpeak;
            }

            if (errorsContainer) {
                clearChildren(errorsContainer);
                if (data.errors.length === 0) {
                    var okNote = document.createElement('p');
                    okNote.className = 'fp-card-text';
                    okNote.style.margin = '0';
                    okNote.textContent = 'No se detectaron errores importantes en tu párrafo. ¡Buen trabajo!';
                    errorsContainer.appendChild(okNote);
                } else {
                    data.errors.forEach(function (errItem) {
                        var card = document.createElement('article');
                        card.className = 'fp-writing-error-item';

                        var diffRow = document.createElement('div');
                        diffRow.className = 'fp-writing-diff-row';

                        if (errItem.original) {
                            var origSpan = document.createElement('span');
                            origSpan.className = 'fp-writing-original';
                            origSpan.textContent = errItem.original;
                            diffRow.appendChild(origSpan);
                        }

                        if (errItem.original && errItem.correction) {
                            var arrow = document.createElement('span');
                            arrow.setAttribute('aria-hidden', 'true');
                            arrow.textContent = '→';
                            diffRow.appendChild(arrow);
                        }

                        if (errItem.correction) {
                            var corrSpan = document.createElement('span');
                            corrSpan.className = 'fp-writing-correction';
                            corrSpan.textContent = errItem.correction;
                            diffRow.appendChild(corrSpan);
                        }

                        card.appendChild(diffRow);

                        if (errItem.explanation_es) {
                            var exp = document.createElement('p');
                            exp.className = 'fp-card-text';
                            exp.style.margin = '0';
                            exp.textContent = errItem.explanation_es;
                            card.appendChild(exp);
                        }

                        errorsContainer.appendChild(card);
                    });
                }
            }

            if (tipsContainer) {
                clearChildren(tipsContainer);
                if (data.tips_es.length === 0) {
                    var fallbackTip = document.createElement('li');
                    fallbackTip.textContent = 'Sigue practicando párrafos cortos cada día para ganar fluidez.';
                    tipsContainer.appendChild(fallbackTip);
                } else {
                    data.tips_es.forEach(function (tipText) {
                        var li = document.createElement('li');
                        li.textContent = tipText;
                        tipsContainer.appendChild(li);
                    });
                }
            }

            if (resultsSection) {
                resultsSection.hidden = false;
                resultsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        async function handleSubmit() {
            if (isSubmitting) {
                return;
            }

            syncKeyNotice();
            if (!ai.hasStudentKey()) {
                setStatus('Configura primero tu clave gratuita de Gemini o Groq en tu Perfil.', true);
                return;
            }

            var userText = textarea ? textarea.value.trim() : '';
            if (userText.length < 10) {
                setStatus('Escribe al menos una frase en inglés (mínimo 10 caracteres) antes de corregir.', true);
                if (textarea) {
                    textarea.focus();
                }
                return;
            }

            var level = levelSelect ? levelSelect.value : 'A1';
            var prompt = buildPrompt(level, userText, activePrompt);

            isSubmitting = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Analizando...';
            }
            setStatus('Evaluando tu texto con tu proveedor de IA...', false);

            try {
                var rawResult = await ai.generate(prompt, {
                    json: true,
                    temperature: 0.3,
                    system: 'You are an expert CEFR English writing tutor for Spanish speakers. Return strictly valid JSON matching the requested schema.'
                });
                var normalized = normalizeResponse(rawResult, ai);
                setStatus('', false);
                renderResults(normalized, level);
            } catch (err) {
                var message = (err && err.message)
                    ? err.message
                    : 'No se pudo completar la corrección. Verifica tu clave API y vuelve a intentarlo.';
                setStatus(message, true);
            } finally {
                isSubmitting = false;
                if (submitBtn) {
                    submitBtn.textContent = 'Corregir con IA';
                }
                syncKeyNotice();
            }
        }

        if (levelSelect) {
            renderSuggestedPrompts(levelSelect.value);
            levelSelect.addEventListener('change', function () {
                renderSuggestedPrompts(levelSelect.value);
            });
        }

        if (textarea) {
            updateCounter();
            textarea.addEventListener('input', updateCounter);
        }

        if (submitBtn) {
            submitBtn.addEventListener('click', handleSubmit);
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (textarea) {
                    textarea.value = '';
                    textarea.focus();
                }
                updateCounter();
                setStatus('', false);
                if (resultsSection) {
                    resultsSection.hidden = true;
                }
                lastCorrectedText = '';
            });
        }

        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                if (!lastCorrectedText) {
                    return;
                }
                if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                    navigator.clipboard.writeText(lastCorrectedText).then(function () {
                        var prev = copyBtn.textContent;
                        copyBtn.textContent = '¡Copiado!';
                        setTimeout(function () {
                            copyBtn.textContent = prev;
                        }, 1500);
                    }).catch(function () {
                        setStatus('No se pudo copiar automáticamente al portapapeles.', true);
                    });
                }
            });
        }

        if (speakBtn) {
            speakBtn.addEventListener('click', function () {
                if (!lastCorrectedText || !window.FluentPace || !window.FluentPace.speech) {
                    return;
                }
                window.FluentPace.speech.speak(lastCorrectedText, { lang: 'en-US', rate: 0.95 });
            });
        }

        syncKeyNotice();
        window.addEventListener('focus', syncKeyNotice);
        window.addEventListener('storage', syncKeyNotice);
    }

    document.addEventListener('DOMContentLoaded', initWritingTutor);
})();
