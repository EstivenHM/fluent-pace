(function () {
    'use strict';

    var LEVEL_GUIDANCE = {
        A1: 'Use very simple vocabulary, short present/past sentences (1-2 short sentences), and slow, clear phrasing suitable for an A1 beginner.',
        A2: 'Use everyday vocabulary and simple connected sentences (1-3 sentences) suitable for an A2 elementary learner.',
        B1: 'Use natural conversational English with clear structure and common idioms (2-3 sentences) suitable for a B1 intermediate learner.',
        B2: 'Use fluent, natural, nuanced English with varied structures and idioms (2-4 sentences) suitable for a B2 upper-intermediate learner.'
    };

    function parseScenariosData() {
        var el = document.getElementById('fp-roleplay-scenarios');
        if (!el) {
            return [];
        }
        try {
            var parsed = JSON.parse(el.textContent || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (err) {
            return [];
        }
    }

    function getSpeechHelper() {
        if (window.FluentPace && window.FluentPace.speech) {
            return window.FluentPace.speech;
        }
        return null;
    }

    function getAiClient() {
        if (window.FluentPace && window.FluentPace.ai) {
            return window.FluentPace.ai;
        }
        return null;
    }

    function initRoleplay() {
        var root = document.querySelector('[data-roleplay-root]');
        if (!root) {
            return;
        }

        var scenarios = parseScenariosData();
        if (scenarios.length === 0) {
            return;
        }

        var scenarioButtons = Array.prototype.slice.call(root.querySelectorAll('[data-roleplay-scenario]'));
        var levelSelect = root.querySelector('[data-roleplay-level]');
        var ttsCheckbox = root.querySelector('[data-roleplay-tts]');
        var resetBtn = root.querySelector('[data-roleplay-reset]');
        var transcriptEl = root.querySelector('[data-roleplay-transcript]');
        var hintsEl = root.querySelector('[data-roleplay-hints]');
        var formEl = root.querySelector('[data-roleplay-form]');
        var inputEl = root.querySelector('[data-roleplay-input]');
        var micBtn = root.querySelector('[data-roleplay-mic]');
        var sendBtn = root.querySelector('[data-roleplay-send]');
        var statusEl = root.querySelector('[data-roleplay-status]');
        var keyNoticeEl = root.querySelector('[data-roleplay-key-notice]');

        var aiClient = getAiClient();
        var speechHelper = getSpeechHelper();
        var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        var speechSynthSupported = speechHelper ? speechHelper.isSupported() : false;

        var defaultScenarioId = root.getAttribute('data-default-scenario') || String(scenarios[0].id || '');
        var defaultLevel = root.getAttribute('data-default-level') || 'A2';

        var state = {
            scenario: findScenario(defaultScenarioId) || scenarios[0],
            level: levelSelect ? String(levelSelect.value || defaultLevel) : defaultLevel,
            history: [],
            isLoading: false,
            activeRecognition: null
        };

        function findScenario(id) {
            for (var i = 0; i < scenarios.length; i++) {
                if (String(scenarios[i].id || '') === String(id || '')) {
                    return scenarios[i];
                }
            }
            return null;
        }

        function setStatus(message, isError) {
            if (!statusEl) {
                return;
            }
            statusEl.textContent = String(message || '');
            statusEl.classList.toggle('is-error', Boolean(isError));
        }

        function stopSpeech() {
            if (speechHelper) {
                speechHelper.stop();
            } else if (window.speechSynthesis) {
                window.speechSynthesis.cancel();
            }
        }

        function speakReply(text) {
            if (!speechSynthSupported || !speechHelper) {
                return;
            }
            var content = String(text || '').trim();
            if (content === '') {
                return;
            }
            speechHelper.speak(content, { rate: 0.95 });
        }

        function stopRecognition() {
            if (state.activeRecognition) {
                try {
                    state.activeRecognition.abort();
                } catch (err) {
                    // Ignore abort errors
                }
                state.activeRecognition = null;
            }
            if (micBtn) {
                micBtn.classList.remove('is-listening');
                micBtn.setAttribute('aria-pressed', 'false');
                micBtn.textContent = 'Hablar';
            }
        }

        function checkApiKeyAvailability() {
            var hasKey = Boolean(aiClient && typeof aiClient.hasStudentKey === 'function' && aiClient.hasStudentKey());
            if (keyNoticeEl) {
                keyNoticeEl.hidden = hasKey;
            }
            if (sendBtn) {
                sendBtn.disabled = !hasKey || state.isLoading;
            }
            if (inputEl) {
                inputEl.disabled = !hasKey || state.isLoading;
            }
            if (micBtn) {
                micBtn.disabled = !hasKey || state.isLoading || typeof SpeechRec !== 'function';
            }
            return hasKey;
        }

        function renderHints() {
            if (!hintsEl) {
                return;
            }
            hintsEl.textContent = '';

            var hints = Array.isArray(state.scenario.hints) ? state.scenario.hints : [];
            if (hints.length === 0) {
                return;
            }

            var label = document.createElement('span');
            label.className = 'fp-help-text';
            label.style.margin = '0';
            label.textContent = 'Ideas para responder:';
            hintsEl.appendChild(label);

            hints.forEach(function (phrase) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'fp-hint-chip';
                chip.textContent = String(phrase);
                chip.addEventListener('click', function () {
                    if (!inputEl || inputEl.disabled) {
                        return;
                    }
                    inputEl.value = String(phrase);
                    inputEl.focus();
                });
                hintsEl.appendChild(chip);
            });
        }

        function renderTranscript() {
            if (!transcriptEl) {
                return;
            }
            transcriptEl.textContent = '';

            state.history.forEach(function (entry) {
                var isAi = entry.role === 'ai';
                var row = document.createElement('div');
                row.className = 'fp-chat-row ' + (isAi ? 'is-ai' : 'is-user');

                var meta = document.createElement('div');
                meta.className = 'fp-chat-meta';

                var speaker = document.createElement('span');
                speaker.textContent = isAi ? (String(state.scenario.title || 'IA') + ' (IA)') : 'Tú';
                meta.appendChild(speaker);

                if (isAi && speechSynthSupported) {
                    var listenBtn = document.createElement('button');
                    listenBtn.type = 'button';
                    listenBtn.className = 'fp-chat-listen-btn';
                    listenBtn.textContent = 'Escuchar';
                    listenBtn.setAttribute('aria-label', 'Escuchar respuesta en inglés');
                    listenBtn.addEventListener('click', function () {
                        speakReply(entry.text);
                    });
                    meta.appendChild(listenBtn);
                }

                var bubble = document.createElement('div');
                bubble.className = 'fp-chat-bubble';
                bubble.textContent = String(entry.text || '');

                row.appendChild(meta);
                row.appendChild(bubble);

                if (isAi && entry.tip && String(entry.tip).trim() !== '') {
                    var tipBox = document.createElement('div');
                    tipBox.className = 'fp-chat-tip';

                    var tipLabel = document.createElement('strong');
                    tipLabel.textContent = 'Consejo: ';
                    tipBox.appendChild(tipLabel);

                    var tipText = document.createTextNode(String(entry.tip).trim());
                    tipBox.appendChild(tipText);

                    row.appendChild(tipBox);
                }

                transcriptEl.appendChild(row);
            });

            transcriptEl.scrollTop = transcriptEl.scrollHeight;
        }

        function updateScenarioButtons() {
            var activeId = String(state.scenario.id || '');
            scenarioButtons.forEach(function (btn) {
                var isActive = btn.getAttribute('data-roleplay-scenario') === activeId;
                btn.classList.toggle('is-active', isActive);
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        }

        function resetConversation(shouldSpeakOpening) {
            stopRecognition();
            stopSpeech();
            state.isLoading = false;
            state.history = [
                {
                    role: 'ai',
                    text: String(state.scenario.opening_en || 'Hello! Ready to practice English today?'),
                    tip: ''
                }
            ];

            updateScenarioButtons();
            renderTranscript();
            renderHints();
            checkApiKeyAvailability();

            if (typeof SpeechRec !== 'function') {
                setStatus('Tu navegador no soporta dictado por voz; escribe tu respuesta en inglés.', false);
            } else {
                setStatus('', false);
            }

            if (shouldSpeakOpening && ttsCheckbox && ttsCheckbox.checked) {
                speakReply(state.history[0].text);
            }
        }

        function buildPrompts() {
            var level = state.level;
            var levelRule = LEVEL_GUIDANCE[level] || LEVEL_GUIDANCE.A2;

            var systemPrompt = [
                'You are ' + String(state.scenario.ai_role || 'a friendly English conversation partner') + '.',
                'Setting: ' + String(state.scenario.setting || 'Everyday English conversation') + '.',
                'The user is ' + String(state.scenario.student_role || 'an English learner') + ' at CEFR level ' + level + '.',
                levelRule,
                'Stay in character, keep the conversation moving naturally, and ask a helpful follow-up question when appropriate.',
                'Return STRICTLY valid JSON with exactly two string keys: "reply_en" (your in-character reply in English) and "tip_es" (a brief, kind 1-sentence grammar/vocabulary tip in Spanish about the student\'s last message, or empty string "" if their message was already natural and correct).'
            ].join(' ');

            var recent = state.history.slice(-12);
            var lines = recent.map(function (item) {
                return (item.role === 'ai' ? 'Assistant' : 'Student') + ': ' + String(item.text || '');
            });

            var userPrompt = [
                'Conversation so far:',
                lines.join('\n'),
                '',
                'Respond as the character to the Student\'s last message using JSON: {"reply_en": "...", "tip_es": "..."}.'
            ].join('\n');

            return {
                system: systemPrompt,
                prompt: userPrompt
            };
        }

        async function sendUserMessage(rawText) {
            var text = String(rawText || '').trim();
            if (text === '' || state.isLoading) {
                return;
            }

            if (!checkApiKeyAvailability()) {
                setStatus('Configura tu clave gratuita de Gemini o Groq en tu Perfil para continuar.', true);
                return;
            }

            stopRecognition();
            stopSpeech();

            state.history.push({
                role: 'user',
                text: text,
                tip: ''
            });
            renderTranscript();

            if (inputEl) {
                inputEl.value = '';
            }

            state.isLoading = true;
            checkApiKeyAvailability();
            setStatus('Pensando respuesta...', false);

            try {
                var built = buildPrompts();
                var result = await aiClient.generate(built.prompt, {
                    system: built.system,
                    json: true,
                    temperature: 0.6
                });

                var replyEn = '';
                var tipEs = '';

                if (result && typeof result === 'object') {
                    replyEn = typeof result.reply_en === 'string' ? result.reply_en.trim() : '';
                    tipEs = typeof result.tip_es === 'string' ? result.tip_es.trim() : '';
                } else if (typeof result === 'string') {
                    replyEn = result.trim();
                }

                if (replyEn === '') {
                    throw new Error('La IA no devolvió una respuesta válida. Intenta enviar tu mensaje de nuevo.');
                }

                state.history.push({
                    role: 'ai',
                    text: replyEn,
                    tip: tipEs
                });
                renderTranscript();
                setStatus('', false);

                if (ttsCheckbox && ttsCheckbox.checked) {
                    speakReply(replyEn);
                }
            } catch (err) {
                var msg = (err && err.message) ? String(err.message) : 'No se pudo obtener respuesta de la IA.';
                setStatus(msg, true);
            } finally {
                state.isLoading = false;
                checkApiKeyAvailability();
                if (inputEl && !inputEl.disabled) {
                    inputEl.focus();
                }
            }
        }

        function startVoiceDictation() {
            if (typeof SpeechRec !== 'function' || state.isLoading) {
                return;
            }

            if (state.activeRecognition) {
                stopRecognition();
                setStatus('Dictado detenido.', false);
                return;
            }

            if (window.isSecureContext === false) {
                setStatus('El dictado por voz requiere abrir el sitio en HTTPS o localhost.', true);
                return;
            }

            stopSpeech();

            var recognition = new SpeechRec();
            recognition.lang = 'en-US';
            recognition.continuous = false;
            recognition.interimResults = true;
            recognition.maxAlternatives = 1;

            state.activeRecognition = recognition;
            if (micBtn) {
                micBtn.classList.add('is-listening');
                micBtn.setAttribute('aria-pressed', 'true');
                micBtn.textContent = 'Detener';
            }
            setStatus('Escuchando en inglés... habla ahora.', false);

            var capturedText = '';

            recognition.onresult = function (event) {
                var transcript = '';
                for (var i = 0; i < event.results.length; i++) {
                    var item = event.results[i];
                    if (item && item[0] && item[0].transcript) {
                        transcript += (transcript ? ' ' : '') + String(item[0].transcript).trim();
                    }
                }
                capturedText = transcript.trim();
                if (inputEl && capturedText !== '') {
                    inputEl.value = capturedText;
                }
            };

            recognition.onerror = function (errEvent) {
                var code = errEvent && errEvent.error ? String(errEvent.error) : 'unknown';
                if (code === 'aborted') {
                    return;
                }
                if (code === 'not-allowed' || code === 'service-not-allowed') {
                    setStatus('Permiso de micrófono denegado. Habilítalo en tu navegador o escribe tu respuesta.', true);
                } else if (code === 'no-speech') {
                    setStatus('No se detectó voz. Intenta hablar de nuevo o escribe tu respuesta.', true);
                } else if (code === 'audio-capture') {
                    setStatus('No se encontró un micrófono activo. Puedes escribir tu respuesta.', true);
                } else if (code === 'network') {
                    setStatus('El reconocimiento de voz del navegador no pudo conectarse. Escribe tu respuesta en inglés.', true);
                } else {
                    setStatus('No se pudo usar el dictado por voz (' + code + '). Puedes escribir tu respuesta.', true);
                }
            };

            recognition.onend = function () {
                if (state.activeRecognition === recognition) {
                    state.activeRecognition = null;
                }
                if (micBtn) {
                    micBtn.classList.remove('is-listening');
                    micBtn.setAttribute('aria-pressed', 'false');
                    micBtn.textContent = 'Hablar';
                }
                if (capturedText !== '') {
                    setStatus('Texto capturado. Revísalo y presiona Enviar.', false);
                    if (inputEl) {
                        inputEl.focus();
                    }
                }
            };

            try {
                recognition.start();
            } catch (err) {
                stopRecognition();
                setStatus('No se pudo iniciar el micrófono. Escribe tu respuesta en inglés.', true);
            }
        }

        scenarioButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-roleplay-scenario') || '';
                var found = findScenario(targetId);
                if (!found) {
                    return;
                }
                state.scenario = found;
                resetConversation(false);
            });
        });

        if (levelSelect) {
            levelSelect.addEventListener('change', function () {
                state.level = String(levelSelect.value || defaultLevel);
            });
        }

        if (ttsCheckbox) {
            if (!speechSynthSupported) {
                ttsCheckbox.checked = false;
                ttsCheckbox.disabled = true;
            }
            ttsCheckbox.addEventListener('change', function () {
                if (!ttsCheckbox.checked) {
                    stopSpeech();
                }
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                resetConversation(false);
            });
        }

        if (micBtn) {
            if (typeof SpeechRec !== 'function') {
                micBtn.disabled = true;
                micBtn.title = 'Reconocimiento de voz no disponible en este navegador';
            } else {
                micBtn.addEventListener('click', startVoiceDictation);
            }
        }

        if (formEl) {
            formEl.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!inputEl) {
                    return;
                }
                sendUserMessage(inputEl.value);
            });
        }

        window.addEventListener('beforeunload', function () {
            stopRecognition();
            stopSpeech();
        });

        resetConversation(false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRoleplay);
    } else {
        initRoleplay();
    }
})();
