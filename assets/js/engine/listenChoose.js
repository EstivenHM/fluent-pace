(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function getSpeechHelper() {
        if (window.FluentPace && window.FluentPace.speech) {
            return window.FluentPace.speech;
        }
        return null;
    }

    function isSpeechSupported(speechHelper) {
        if (speechHelper && typeof speechHelper.isSupported === 'function') {
            return Boolean(speechHelper.isSupported());
        }
        return typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined';
    }

    window.FluentPaceEngine.listen_choose = function (container, exercise, onResult) {
        if (typeof window.FluentPaceEngine.cleanupSpeech === 'function') {
            window.FluentPaceEngine.cleanupSpeech();
        }

        var speechHelper = getSpeechHelper();
        var ttsAvailable = isSpeechSupported(speechHelper);
        var phrase = String(exercise.phrase || '').trim();
        var options = Array.isArray(exercise.options) ? exercise.options : [];
        var correctIndex = typeof exercise.answer === 'number' ? exercise.answer : 0;
        var explanationText = typeof exercise.explanation === 'string' ? exercise.explanation.trim() : '';

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-lc-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge fp-badge-accent';
        badge.textContent = 'Escuchar y elegir';

        var instruction = document.createElement('p');
        instruction.className = 'fp-exercise-prompt';
        instruction.textContent = (typeof exercise.prompt === 'string' && exercise.prompt.trim() !== '')
            ? exercise.prompt.trim()
            : 'Escucha la frase con atención y elige la opción correcta.';

        var audioPanel = document.createElement('div');
        audioPanel.className = 'fp-lc-audio-panel';

        var audioActions = document.createElement('div');
        audioActions.className = 'fp-lc-audio-actions';

        var normalBtn = document.createElement('button');
        normalBtn.type = 'button';
        normalBtn.className = 'fp-btn fp-btn-primary fp-lc-play-btn';
        normalBtn.textContent = 'Escuchar normal (1.0x)';
        normalBtn.disabled = !ttsAvailable || phrase === '';

        var slowBtn = document.createElement('button');
        slowBtn.type = 'button';
        slowBtn.className = 'fp-btn fp-btn-secondary fp-lc-play-btn';
        slowBtn.textContent = 'Escuchar lento (0.7x)';
        slowBtn.disabled = !ttsAvailable || phrase === '';

        audioActions.appendChild(normalBtn);
        audioActions.appendChild(slowBtn);
        audioPanel.appendChild(audioActions);

        var transcriptBox = document.createElement('div');
        transcriptBox.className = 'fp-lc-transcript';
        transcriptBox.hidden = true;

        var transcriptLabel = document.createElement('span');
        transcriptLabel.className = 'fp-lc-transcript-label';
        transcriptLabel.textContent = 'Transcripción:';

        var transcriptText = document.createElement('p');
        transcriptText.className = 'fp-lc-transcript-text';
        transcriptText.textContent = phrase;

        transcriptBox.appendChild(transcriptLabel);
        transcriptBox.appendChild(transcriptText);

        var fallbackRow = null;
        var revealBtn = null;

        if (!ttsAvailable) {
            fallbackRow = document.createElement('div');
            fallbackRow.className = 'fp-lc-fallback-row';

            var fallbackNote = document.createElement('p');
            fallbackNote.className = 'fp-help-text fp-lc-fallback-note';
            fallbackNote.textContent = 'El audio de lectura no está disponible en este navegador. Puedes mostrar el texto para responder.';

            revealBtn = document.createElement('button');
            revealBtn.type = 'button';
            revealBtn.className = 'fp-btn fp-btn-secondary fp-lc-reveal-btn';
            revealBtn.textContent = 'Mostrar texto';
            revealBtn.addEventListener('click', function () {
                transcriptBox.hidden = false;
                revealBtn.disabled = true;
                revealBtn.hidden = true;
            });

            fallbackRow.appendChild(fallbackNote);
            fallbackRow.appendChild(revealBtn);
            audioPanel.appendChild(fallbackRow);
        }

        function setPlayingButton(activeBtn) {
            normalBtn.classList.toggle('is-playing', activeBtn === normalBtn);
            slowBtn.classList.toggle('is-playing', activeBtn === slowBtn);
        }

        function speakPhrase(rate, triggerBtn) {
            if (!ttsAvailable || phrase === '') {
                return;
            }

            setPlayingButton(triggerBtn);

            var clearPlaying = function () {
                setPlayingButton(null);
            };

            if (speechHelper && typeof speechHelper.speak === 'function') {
                speechHelper.speak(phrase, {
                    rate: rate,
                    onEnd: clearPlaying,
                    onError: clearPlaying
                });
                return;
            }

            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(phrase);
            utterance.lang = 'en-US';
            utterance.rate = rate;
            utterance.onend = clearPlaying;
            utterance.onerror = clearPlaying;
            window.speechSynthesis.speak(utterance);
        }

        normalBtn.addEventListener('click', function () {
            speakPhrase(1.0, normalBtn);
        });

        slowBtn.addEventListener('click', function () {
            speakPhrase(0.7, slowBtn);
        });

        var optionsList = document.createElement('div');
        optionsList.className = 'fp-options-list';
        optionsList.setAttribute('role', 'group');
        optionsList.setAttribute('aria-label', 'Opciones de respuesta');

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var answered = false;

        options.forEach(function (optionText, index) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fp-option-btn fp-lc-option';
            btn.textContent = String(optionText);

            btn.addEventListener('click', function () {
                if (answered) {
                    return;
                }
                answered = true;

                var isCorrect = index === correctIndex;
                var allButtons = optionsList.querySelectorAll('button');
                allButtons.forEach(function (itemBtn, itemIndex) {
                    itemBtn.disabled = true;
                    if (itemIndex === correctIndex) {
                        itemBtn.classList.add('is-correct');
                    } else if (itemIndex === index && !isCorrect) {
                        itemBtn.classList.add('is-wrong');
                    }
                });

                transcriptBox.hidden = false;
                if (revealBtn) {
                    revealBtn.disabled = true;
                    revealBtn.hidden = true;
                }

                feedback.hidden = false;
                feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');

                var heading = document.createElement('strong');
                heading.textContent = isCorrect ? '¡Correcto!' : 'Incorrecto.';

                feedback.textContent = '';
                feedback.appendChild(heading);

                if (explanationText !== '') {
                    var space = document.createTextNode(' ');
                    var explanationEl = document.createElement('span');
                    explanationEl.textContent = explanationText;
                    feedback.appendChild(space);
                    feedback.appendChild(explanationEl);
                }

                if (typeof onResult === 'function') {
                    onResult({ isCorrect: isCorrect });
                }
            });

            optionsList.appendChild(btn);
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(instruction);
        wrapper.appendChild(audioPanel);
        wrapper.appendChild(transcriptBox);
        wrapper.appendChild(optionsList);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
