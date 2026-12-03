(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    var activeCleanup = null;

    var CONTRACTION_MAP = [
        [/\bi'm\b/g, 'i am'],
        [/\byou're\b/g, 'you are'],
        [/\bwe're\b/g, 'we are'],
        [/\bthey're\b/g, 'they are'],
        [/\bhe's\b/g, 'he is'],
        [/\bshe's\b/g, 'she is'],
        [/\bit's\b/g, 'it is'],
        [/\bthat's\b/g, 'that is'],
        [/\bthere's\b/g, 'there is'],
        [/\bwhat's\b/g, 'what is'],
        [/\bwho's\b/g, 'who is'],
        [/\bwhere's\b/g, 'where is'],
        [/\bi've\b/g, 'i have'],
        [/\byou've\b/g, 'you have'],
        [/\bwe've\b/g, 'we have'],
        [/\bthey've\b/g, 'they have'],
        [/\bi'll\b/g, 'i will'],
        [/\byou'll\b/g, 'you will'],
        [/\bhe'll\b/g, 'he will'],
        [/\bshe'll\b/g, 'she will'],
        [/\bwe'll\b/g, 'we will'],
        [/\bthey'll\b/g, 'they will'],
        [/\bi'd\b/g, 'i would'],
        [/\byou'd\b/g, 'you would'],
        [/\bhe'd\b/g, 'he would'],
        [/\bshe'd\b/g, 'she would'],
        [/\bwe'd\b/g, 'we would'],
        [/\bthey'd\b/g, 'they would'],
        [/\bcan't\b/g, 'cannot'],
        [/\bwon't\b/g, 'will not'],
        [/\bdon't\b/g, 'do not'],
        [/\bdoesn't\b/g, 'does not'],
        [/\bdidn't\b/g, 'did not'],
        [/\bisn't\b/g, 'is not'],
        [/\baren't\b/g, 'are not'],
        [/\bwasn't\b/g, 'was not'],
        [/\bweren't\b/g, 'were not'],
        [/\bhaven't\b/g, 'have not'],
        [/\bhasn't\b/g, 'has not'],
        [/\bhadn't\b/g, 'had not'],
        [/\bcouldn't\b/g, 'could not'],
        [/\bwouldn't\b/g, 'would not'],
        [/\bshouldn't\b/g, 'should not'],
        [/\blet's\b/g, 'let us']
    ];

    function normalizeForComparison(text) {
        var normalized = String(text || '')
            .replace(/[\u2018\u2019]/g, "'")
            .toLowerCase();

        for (var i = 0; i < CONTRACTION_MAP.length; i++) {
            normalized = normalized.replace(CONTRACTION_MAP[i][0], CONTRACTION_MAP[i][1]);
        }

        return normalized
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function computeWordSimilarity(expected, spoken) {
        var expectedWords = normalizeForComparison(expected).split(' ').filter(Boolean);
        var spokenWords = normalizeForComparison(spoken).split(' ').filter(Boolean);

        if (expectedWords.length === 0 || spokenWords.length === 0) {
            return 0;
        }

        if (expectedWords.join(' ') === spokenWords.join(' ')) {
            return 1;
        }

        var spokenCounts = {};
        spokenWords.forEach(function (w) {
            spokenCounts[w] = (spokenCounts[w] || 0) + 1;
        });

        var matches = 0;
        expectedWords.forEach(function (w) {
            if (spokenCounts[w] > 0) {
                matches += 1;
                spokenCounts[w] -= 1;
            }
        });

        return matches / expectedWords.length;
    }

    function getSpeechHelper() {
        if (window.FluentPace && window.FluentPace.speech) {
            return window.FluentPace.speech;
        }
        return null;
    }

    function formatVoiceLabel(voice) {
        var cleanName = String(voice.name || 'Voz en inglés')
            .replace(/^Microsoft\s+/i, '')
            .replace(/\s+-\s+English\s*\([^)]+\)/i, '')
            .replace(/\s+Online\s+\(Natural\)/i, ' (Natural)')
            .trim();
        return cleanName + ' · ' + (voice.lang || 'en');
    }

    function warmUpMicrophone() {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            return Promise.resolve();
        }

        return navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
            if (stream && typeof stream.getTracks === 'function') {
                stream.getTracks().forEach(function (track) {
                    track.stop();
                });
            }
        });
    }

    window.FluentPaceEngine.cleanupSpeech = function () {
        if (typeof activeCleanup === 'function') {
            activeCleanup();
            activeCleanup = null;
        }
        var helper = getSpeechHelper();
        if (helper) {
            helper.stop();
        } else if (window.speechSynthesis) {
            window.speechSynthesis.cancel();
        }
    };

    window.FluentPaceEngine.listening_speaking = function (container, exercise, onResult, options) {
        window.FluentPaceEngine.cleanupSpeech();

        var support = (options && options.spanishSupport) ? options.spanishSupport : {};
        var hideSpanish = Boolean(support.hide_spanish);
        var collapsibleSpanish = Boolean(support.collapsible_spanish);

        var phrase = String(exercise.phrase || '');
        var translationText = String(exercise.translation || '');

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge fp-badge-accent';
        badge.textContent = 'Listening y Speaking';

        var phraseEl = document.createElement('p');
        phraseEl.className = 'fp-speech-phrase';
        phraseEl.textContent = phrase;

        var translationEl = document.createElement('p');
        translationEl.className = 'fp-card-text';
        translationEl.textContent = translationText;

        var listenGroup = document.createElement('div');
        listenGroup.className = 'fp-speech-controls';

        var speechHelper = getSpeechHelper();
        var synthSupported = speechHelper
            ? speechHelper.isSupported()
            : (typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined');

        var normalBtn = document.createElement('button');
        normalBtn.type = 'button';
        normalBtn.className = 'fp-btn fp-btn-secondary';
        normalBtn.textContent = 'Escuchar normal (1.0x)';
        normalBtn.disabled = !synthSupported;

        var slowBtn = document.createElement('button');
        slowBtn.type = 'button';
        slowBtn.className = 'fp-btn fp-btn-secondary';
        slowBtn.textContent = 'Escuchar lento (0.7x)';
        slowBtn.disabled = !synthSupported;

        listenGroup.appendChild(normalBtn);
        listenGroup.appendChild(slowBtn);

        var voiceRow = document.createElement('div');
        voiceRow.className = 'fp-voice-picker';
        voiceRow.hidden = true;

        var voiceLabel = document.createElement('label');
        voiceLabel.className = 'fp-voice-label';
        voiceLabel.textContent = 'Voz de lectura:';

        var voiceSelect = document.createElement('select');
        voiceSelect.className = 'fp-voice-select';
        voiceSelect.setAttribute('aria-label', 'Seleccionar voz de lectura en inglés');

        voiceRow.appendChild(voiceLabel);
        voiceRow.appendChild(voiceSelect);

        if (synthSupported && speechHelper) {
            var populateVoices = function (voices) {
                if (!voices || voices.length === 0) {
                    voiceRow.hidden = true;
                    return;
                }

                var preferred = speechHelper.getPreferredVoice();
                var preferredId = preferred ? (preferred.voiceURI || preferred.name) : '';

                voiceSelect.textContent = '';
                voices.forEach(function (voice) {
                    var option = document.createElement('option');
                    var id = voice.voiceURI || voice.name;
                    option.value = id;
                    option.textContent = formatVoiceLabel(voice);
                    if (id === preferredId) {
                        option.selected = true;
                    }
                    voiceSelect.appendChild(option);
                });

                voiceRow.hidden = false;
            };

            voiceSelect.addEventListener('change', function () {
                speechHelper.setPreferredVoice(voiceSelect.value);
            });

            speechHelper.onVoicesReady(populateVoices);
        }

        var statusBox = document.createElement('div');
        statusBox.className = 'fp-feedback-box';
        statusBox.hidden = true;

        var resolved = false;
        var hasListened = false;
        var activeRecognition = null;
        var silenceTimer = null;

        function clearSilenceTimer() {
            if (silenceTimer !== null) {
                window.clearTimeout(silenceTimer);
                silenceTimer = null;
            }
        }

        function computePronunciationBreakdown(expectedPhrase, spokenTranscript) {
            var scorer = window.FluentPaceEngine && window.FluentPaceEngine.pronunciationScore;
            if (!scorer || typeof scorer.score !== 'function') {
                return null;
            }
            return scorer.score(expectedPhrase, spokenTranscript);
        }

        function setStatus(text, stateClass, breakdownResult) {
            statusBox.hidden = false;
            statusBox.className = stateClass ? ('fp-feedback-box ' + stateClass) : 'fp-feedback-box';
            statusBox.textContent = '';

            var messageEl = document.createElement('div');
            messageEl.textContent = text;
            statusBox.appendChild(messageEl);

            if (
                breakdownResult &&
                window.FluentPaceEngine &&
                window.FluentPaceEngine.pronunciationScore &&
                typeof window.FluentPaceEngine.pronunciationScore.renderBreakdown === 'function'
            ) {
                window.FluentPaceEngine.pronunciationScore.renderBreakdown(statusBox, breakdownResult);
            }
        }

        function finishExercise(message, breakdownResult) {
            if (resolved) {
                return;
            }
            resolved = true;
            clearSilenceTimer();
            if (activeRecognition) {
                try {
                    activeRecognition.abort();
                } catch (err) {
                    // Ignore abort errors
                }
                activeRecognition = null;
            }
            setStatus(message, 'is-correct', breakdownResult);
            onResult({ isCorrect: true });
        }

        function speak(rate) {
            if (!synthSupported) {
                return;
            }

            hasListened = true;
            if (speechHelper) {
                speechHelper.speak(phrase, { rate: rate });
                return;
            }

            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(phrase);
            utterance.lang = 'en-US';
            utterance.rate = rate;
            window.speechSynthesis.speak(utterance);
        }

        normalBtn.addEventListener('click', function () {
            speak(1.0);
        });

        slowBtn.addEventListener('click', function () {
            speak(0.7);
        });

        var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        var micControls = document.createElement('div');
        micControls.className = 'fp-speech-controls';

        if (typeof SpeechRec === 'function') {
            var micBtn = document.createElement('button');
            micBtn.type = 'button';
            micBtn.className = 'fp-btn fp-btn-primary fp-mic-btn';
            micBtn.textContent = 'Practicar pronunciación';

            var skipBtn = document.createElement('button');
            skipBtn.type = 'button';
            skipBtn.className = 'fp-btn fp-btn-secondary';
            skipBtn.textContent = 'Continuar en modo escucha';

            var isStarting = false;
            var stoppedByUser = false;

            function resetMicButton() {
                micBtn.classList.remove('is-listening');
                micBtn.textContent = 'Practicar pronunciación';
            }

            activeCleanup = function () {
                clearSilenceTimer();
                stoppedByUser = true;
                isStarting = false;
                if (activeRecognition) {
                    try {
                        activeRecognition.abort();
                    } catch (err) {
                        // Ignore abort errors
                    }
                    activeRecognition = null;
                }
                resetMicButton();
            };

            function startRecognitionSession() {
                var recognition = new SpeechRec();
                recognition.lang = 'en-US';
                recognition.continuous = true;
                recognition.interimResults = true;
                recognition.maxAlternatives = 5;

                var bestScore = 0;
                var bestTranscript = '';
                var lastErrorCode = '';

                stoppedByUser = false;
                activeRecognition = recognition;

                micBtn.classList.add('is-listening');
                micBtn.textContent = 'Detener y evaluar';
                setStatus('Activando micrófono... espera un instante y pronuncia la frase en inglés.', '');

                function evaluateCandidate(candidate) {
                    var clean = String(candidate || '').trim();
                    if (clean === '') {
                        return;
                    }
                    var score = computeWordSimilarity(phrase, clean);
                    if (score > bestScore || (score === bestScore && bestTranscript === '')) {
                        bestScore = score;
                        bestTranscript = clean;
                    }
                }

                recognition.onaudiostart = function () {
                    if (!resolved && activeRecognition === recognition) {
                        setStatus('Micrófono activo. Pronuncia la frase en voz alta ahora...', '');
                    }
                };

                recognition.onspeechstart = function () {
                    if (!resolved && activeRecognition === recognition) {
                        setStatus('Te estoy escuchando...', '');
                    }
                };

                recognition.onresult = function (event) {
                    if (resolved) {
                        return;
                    }

                    var combinedFinal = '';
                    var combinedInterim = '';
                    var hasNewFinal = false;

                    for (var i = 0; i < event.results.length; i++) {
                        var resultItem = event.results[i];
                        if (!resultItem || !resultItem[0]) {
                            continue;
                        }

                        var primaryText = String(resultItem[0].transcript || '').trim();
                        if (resultItem.isFinal) {
                            combinedFinal += (combinedFinal ? ' ' : '') + primaryText;
                            hasNewFinal = true;
                        } else {
                            combinedInterim += (combinedInterim ? ' ' : '') + primaryText;
                        }

                        for (var alt = 0; alt < resultItem.length; alt++) {
                            evaluateCandidate(resultItem[alt].transcript);
                        }
                    }

                    var fullSpoken = (combinedFinal + ' ' + combinedInterim).trim();
                    evaluateCandidate(combinedFinal);
                    evaluateCandidate(fullSpoken);

                    if (bestScore >= 0.7) {
                        micBtn.disabled = true;
                        skipBtn.disabled = true;
                        finishExercise(
                            '¡Excelente pronunciación! Escuchado: "' + bestTranscript + '"',
                            computePronunciationBreakdown(phrase, bestTranscript)
                        );
                        return;
                    }

                    if (fullSpoken !== '') {
                        setStatus('Escuchando: "' + fullSpoken + '"', '');
                    }

                    if (hasNewFinal) {
                        clearSilenceTimer();
                        silenceTimer = window.setTimeout(function () {
                            if (activeRecognition === recognition && !resolved) {
                                try {
                                    recognition.stop();
                                } catch (err) {
                                    // Ignore stop errors
                                }
                            }
                        }, 2200);
                    }
                };

                recognition.onerror = function (errEvent) {
                    var code = errEvent && errEvent.error ? String(errEvent.error) : 'unknown';
                    lastErrorCode = code;

                    if (resolved || (code === 'aborted' && stoppedByUser)) {
                        return;
                    }

                    var reason;
                    if (code === 'not-allowed' || code === 'service-not-allowed') {
                        reason = 'Permiso de micrófono denegado. Habilita el micrófono en la barra de direcciones del navegador y vuelve a intentarlo.';
                    } else if (code === 'audio-capture') {
                        reason = 'No se detectó ningún micrófono activo. Revisa que tu micrófono esté conectado y no esté silenciado.';
                    } else if (code === 'no-speech') {
                        reason = 'No se detectó voz en el micrófono. Habla un poco más fuerte o verifica qué micrófono está seleccionado en tu navegador.';
                    } else if (code === 'network') {
                        reason = 'El servicio de reconocimiento de voz del navegador no pudo conectarse (común en Brave o sin internet). Prueba en Google Chrome o Microsoft Edge.';
                    } else {
                        reason = 'No se pudo completar el reconocimiento de voz (' + code + '). Intenta de nuevo o continúa en modo escucha.';
                    }

                    setStatus(reason, 'is-wrong');
                };

                recognition.onend = function () {
                    clearSilenceTimer();
                    if (activeRecognition === recognition) {
                        activeRecognition = null;
                    }
                    resetMicButton();

                    if (resolved) {
                        return;
                    }

                    if (bestTranscript !== '' && bestScore >= 0.7) {
                        micBtn.disabled = true;
                        skipBtn.disabled = true;
                        finishExercise(
                            '¡Excelente pronunciación! Escuchado: "' + bestTranscript + '"',
                            computePronunciationBreakdown(phrase, bestTranscript)
                        );
                        return;
                    }

                    if (bestTranscript !== '') {
                        setStatus(
                            'Se escuchó: "' + bestTranscript + '". Inténtalo otra vez o continúa en modo escucha.',
                            'is-wrong',
                            computePronunciationBreakdown(phrase, bestTranscript)
                        );
                        return;
                    }

                    if (lastErrorCode === '' || (lastErrorCode === 'aborted' && stoppedByUser)) {
                        setStatus(
                            'No se captó ninguna palabra. Verifica que tu micrófono tenga volumen y vuelve a intentarlo.',
                            'is-wrong'
                        );
                    }
                };

                try {
                    recognition.start();
                } catch (err) {
                    activeRecognition = null;
                    resetMicButton();
                    setStatus('No se pudo iniciar el micrófono. Recarga la página e inténtalo de nuevo.', 'is-wrong');
                }
            }

            micBtn.addEventListener('click', function () {
                if (resolved || isStarting) {
                    return;
                }

                if (activeRecognition) {
                    stoppedByUser = true;
                    clearSilenceTimer();
                    try {
                        activeRecognition.stop();
                    } catch (err) {
                        activeRecognition = null;
                        resetMicButton();
                    }
                    return;
                }

                if (window.isSecureContext === false) {
                    setStatus(
                        'El reconocimiento de voz requiere abrir el sitio en HTTPS o localhost.',
                        'is-wrong'
                    );
                    return;
                }

                if (speechHelper) {
                    speechHelper.stop();
                } else if (window.speechSynthesis) {
                    window.speechSynthesis.cancel();
                }

                isStarting = true;
                micBtn.classList.add('is-listening');
                micBtn.textContent = 'Preparando micrófono...';
                setStatus('Solicitando acceso al micrófono...', '');

                warmUpMicrophone()
                    .then(function () {
                        isStarting = false;
                        if (!resolved) {
                            startRecognitionSession();
                        }
                    })
                    .catch(function (err) {
                        isStarting = false;
                        resetMicButton();

                        var errName = err && err.name ? String(err.name) : '';
                        if (errName === 'NotAllowedError' || errName === 'PermissionDeniedError') {
                            setStatus(
                                'Permiso de micrófono denegado. Permite el acceso al micrófono en tu navegador e inténtalo de nuevo.',
                                'is-wrong'
                            );
                        } else if (errName === 'NotFoundError' || errName === 'DevicesNotFoundError') {
                            setStatus(
                                'No se encontró ningún micrófono conectado en este dispositivo.',
                                'is-wrong'
                            );
                        } else if (errName === 'NotReadableError' || errName === 'TrackStartError') {
                            setStatus(
                                'Tu micrófono está siendo usado por otra aplicación. Ciérrala e inténtalo de nuevo.',
                                'is-wrong'
                            );
                        } else {
                            // Fall back to starting SpeechRecognition directly if getUserMedia had an unexpected issue
                            startRecognitionSession();
                        }
                    });
            });

            skipBtn.addEventListener('click', function () {
                micBtn.disabled = true;
                skipBtn.disabled = true;
                finishExercise(hasListened
                    ? 'Práctica auditiva completada.'
                    : 'Ejercicio completado en modo lectura/escucha.');
            });

            micControls.appendChild(micBtn);
            micControls.appendChild(skipBtn);
        } else {
            var unsupportedNote = document.createElement('p');
            unsupportedNote.className = 'fp-help-text';
            unsupportedNote.textContent = 'Tu navegador no soporta reconocimiento de voz por micrófono (usa Google Chrome o Microsoft Edge); practica escuchando la frase y continúa.';

            var continueBtn = document.createElement('button');
            continueBtn.type = 'button';
            continueBtn.className = 'fp-btn fp-btn-primary';
            continueBtn.textContent = 'Continuar en modo escucha';
            continueBtn.addEventListener('click', function () {
                continueBtn.disabled = true;
                finishExercise('Práctica auditiva completada.');
            });

            micControls.appendChild(unsupportedNote);
            micControls.appendChild(continueBtn);
        }

        wrapper.appendChild(badge);
        wrapper.appendChild(phraseEl);
        if (translationText !== '' && !hideSpanish) {
            if (collapsibleSpanish) {
                var revealWrap = document.createElement('div');
                revealWrap.className = 'fp-es-reveal-wrap';

                var revealBtn = document.createElement('button');
                revealBtn.type = 'button';
                revealBtn.className = 'fp-btn fp-btn-secondary fp-btn-sm';
                revealBtn.textContent = 'Ver significado en español';

                translationEl.hidden = true;
                revealBtn.addEventListener('click', function () {
                    translationEl.hidden = !translationEl.hidden;
                    revealBtn.textContent = translationEl.hidden
                        ? 'Ver significado en español'
                        : 'Ocultar significado';
                });

                revealWrap.appendChild(revealBtn);
                revealWrap.appendChild(translationEl);
                wrapper.appendChild(revealWrap);
            } else {
                wrapper.appendChild(translationEl);
            }
        }
        wrapper.appendChild(listenGroup);
        wrapper.appendChild(voiceRow);
        wrapper.appendChild(micControls);
        wrapper.appendChild(statusBox);
        container.appendChild(wrapper);
    };
})();
