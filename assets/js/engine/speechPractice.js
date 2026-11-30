(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function normalizeForComparison(text) {
        return String(text || '')
            .replace(/[\u2018\u2019]/g, "'")
            .toLowerCase()
            .replace(/[^a-z0-9'\s]/g, ' ')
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

        var spokenSet = {};
        spokenWords.forEach(function (w) {
            spokenSet[w] = true;
        });

        var matches = 0;
        expectedWords.forEach(function (w) {
            if (spokenSet[w]) {
                matches += 1;
            }
        });

        return matches / expectedWords.length;
    }

    function pickEnglishVoice() {
        if (!window.speechSynthesis || typeof window.speechSynthesis.getVoices !== 'function') {
            return null;
        }

        var voices = window.speechSynthesis.getVoices();
        if (!voices || voices.length === 0) {
            return null;
        }

        return voices.find(function (v) { return /^en[-_]US$/i.test(v.lang); })
            || voices.find(function (v) { return /^en[-_]GB$/i.test(v.lang); })
            || voices.find(function (v) { return /^en/i.test(v.lang); })
            || null;
    }

    window.FluentPaceEngine.listening_speaking = function (container, exercise, onResult) {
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

        var synthSupported = typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined';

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

        var statusBox = document.createElement('div');
        statusBox.className = 'fp-feedback-box';
        statusBox.hidden = true;

        var resolved = false;
        var hasListened = false;

        function finishExercise(message) {
            if (resolved) {
                return;
            }
            resolved = true;
            statusBox.hidden = false;
            statusBox.className = 'fp-feedback-box is-correct';
            statusBox.textContent = message;
            onResult({ isCorrect: true });
        }

        function speak(rate) {
            if (!synthSupported) {
                return;
            }

            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(phrase);
            utterance.lang = 'en-US';
            utterance.rate = rate;

            var voice = pickEnglishVoice();
            if (voice) {
                utterance.voice = voice;
            }

            hasListened = true;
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

            var activeRecognition = null;

            micBtn.addEventListener('click', function () {
                if (resolved) {
                    return;
                }

                if (activeRecognition) {
                    activeRecognition.stop();
                    return;
                }

                var recognition = new SpeechRec();
                recognition.lang = 'en-US';
                recognition.interimResults = false;
                recognition.maxAlternatives = 3;
                activeRecognition = recognition;

                micBtn.classList.add('is-listening');
                micBtn.textContent = 'Escuchando... habla ahora';
                statusBox.hidden = false;
                statusBox.className = 'fp-feedback-box';
                statusBox.textContent = 'Pronuncia la frase en voz alta...';

                recognition.onresult = function (event) {
                    var bestScore = 0;
                    var bestTranscript = '';

                    if (event.results && event.results[0]) {
                        for (var i = 0; i < event.results[0].length; i++) {
                            var candidate = event.results[0][i].transcript || '';
                            var score = computeWordSimilarity(phrase, candidate);
                            if (score >= bestScore) {
                                bestScore = score;
                                bestTranscript = candidate;
                            }
                        }
                    }

                    if (bestScore >= 0.7) {
                        micBtn.disabled = true;
                        skipBtn.disabled = true;
                        finishExercise('¡Excelente pronunciación! Escuchado: "' + bestTranscript + '"');
                    } else {
                        statusBox.hidden = false;
                        statusBox.className = 'fp-feedback-box is-wrong';
                        statusBox.textContent = 'Se escuchó: "' + (bestTranscript || '...') + '". Inténtalo otra vez o continúa en modo escucha.';
                    }
                };

                recognition.onerror = function (errEvent) {
                    var reason = errEvent && errEvent.error === 'not-allowed'
                        ? 'Permiso de micrófono denegado. Puedes continuar en modo escucha.'
                        : 'No se pudo captar tu voz con claridad. Intenta de nuevo o continúa en modo escucha.';
                    statusBox.hidden = false;
                    statusBox.className = 'fp-feedback-box is-wrong';
                    statusBox.textContent = reason;
                };

                recognition.onend = function () {
                    activeRecognition = null;
                    micBtn.classList.remove('is-listening');
                    micBtn.textContent = 'Practicar pronunciación';
                };

                try {
                    recognition.start();
                } catch (err) {
                    activeRecognition = null;
                    micBtn.classList.remove('is-listening');
                    micBtn.textContent = 'Practicar pronunciación';
                }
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
            unsupportedNote.textContent = 'Tu navegador no soporta reconocimiento de voz por micrófono; practica escuchando la frase y continúa.';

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
        if (translationText !== '') {
            wrapper.appendChild(translationEl);
        }
        wrapper.appendChild(listenGroup);
        wrapper.appendChild(micControls);
        wrapper.appendChild(statusBox);
        container.appendChild(wrapper);
    };
})();
