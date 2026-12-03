(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function getSpeechHelper() {
        if (window.FluentPace && window.FluentPace.speech) {
            return window.FluentPace.speech;
        }
        return null;
    }

    function isTtsSupported(helper) {
        if (helper && typeof helper.isSupported === 'function') {
            return helper.isSupported();
        }
        return typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined';
    }

    function speakWord(text, rate, helper) {
        var word = String(text || '').trim();
        if (word === '') {
            return false;
        }

        if (helper && typeof helper.speak === 'function') {
            return helper.speak(word, { rate: rate });
        }

        if (typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined') {
            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(word);
            utterance.lang = 'en-US';
            utterance.rate = rate;
            window.speechSynthesis.speak(utterance);
            return true;
        }

        return false;
    }

    window.FluentPaceEngine.minimal_pairs = function (container, exercise, onResult) {
        var speechHelper = getSpeechHelper();
        if (speechHelper && typeof speechHelper.stop === 'function') {
            speechHelper.stop();
        } else if (typeof window.speechSynthesis !== 'undefined') {
            window.speechSynthesis.cancel();
        }

        var pair = Array.isArray(exercise && exercise.pair) ? exercise.pair : [];
        var words = [String(pair[0] || ''), String(pair[1] || '')];
        var target = exercise && exercise.target === 1 ? 1 : 0;
        var tipText = exercise && typeof exercise.tip === 'string' ? exercise.tip.trim() : '';
        var ttsSupported = isTtsSupported(speechHelper);

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-mp-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge fp-badge-accent';
        badge.textContent = 'Pares mínimos';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = 'Escucha la palabra y selecciona cuál oíste:';

        var audioControls = document.createElement('div');
        audioControls.className = 'fp-mp-audio-controls';

        var normalBtn = document.createElement('button');
        normalBtn.type = 'button';
        normalBtn.className = 'fp-btn fp-btn-primary fp-mp-play-btn';
        normalBtn.textContent = 'Escuchar (1.0x)';
        normalBtn.disabled = !ttsSupported;

        var slowBtn = document.createElement('button');
        slowBtn.type = 'button';
        slowBtn.className = 'fp-btn fp-btn-secondary fp-mp-play-btn';
        slowBtn.textContent = 'Escuchar lento (0.7x)';
        slowBtn.disabled = !ttsSupported;

        normalBtn.addEventListener('click', function () {
            speakWord(words[target], 1.0, speechHelper);
        });

        slowBtn.addEventListener('click', function () {
            speakWord(words[target], 0.7, speechHelper);
        });

        audioControls.appendChild(normalBtn);
        audioControls.appendChild(slowBtn);

        var pairGrid = document.createElement('div');
        pairGrid.className = 'fp-mp-pair-grid';

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var compareBox = document.createElement('div');
        compareBox.className = 'fp-mp-compare';
        compareBox.hidden = true;

        var compareTitle = document.createElement('p');
        compareTitle.className = 'fp-mp-compare-title';
        compareTitle.textContent = 'Compara ambas pronunciaciones:';

        var compareButtonsRow = document.createElement('div');
        compareButtonsRow.className = 'fp-mp-compare-actions';

        words.forEach(function (word, idx) {
            var compareBtn = document.createElement('button');
            compareBtn.type = 'button';
            compareBtn.className = 'fp-btn fp-btn-secondary fp-mp-compare-btn';
            compareBtn.textContent = 'Escuchar "' + word + '"';
            compareBtn.disabled = !ttsSupported;
            compareBtn.addEventListener('click', function () {
                speakWord(words[idx], 0.95, speechHelper);
            });
            compareButtonsRow.appendChild(compareBtn);
        });

        compareBox.appendChild(compareTitle);
        compareBox.appendChild(compareButtonsRow);

        var resolved = false;
        var pairButtons = [];
        var fallbackBtn = null;

        function renderFeedback(isCorrect, skippedAudio) {
            feedback.hidden = false;
            feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');
            feedback.textContent = '';

            var heading = document.createElement('strong');
            if (skippedAudio) {
                heading.textContent = 'Modo sin audio. ';
            } else {
                heading.textContent = isCorrect ? '¡Correcto! ' : 'Incorrecto. ';
            }

            var detail = document.createElement('span');
            detail.textContent = 'La palabra objetivo era "' + words[target] + '".';

            feedback.appendChild(heading);
            feedback.appendChild(detail);

            if (tipText !== '') {
                var tipEl = document.createElement('p');
                tipEl.className = 'fp-mp-tip';
                tipEl.textContent = 'Consejo: ' + tipText;
                feedback.appendChild(tipEl);
            }
        }

        function resolveExercise(selectedIndex, skippedAudio) {
            if (resolved) {
                return;
            }
            resolved = true;

            var isCorrect = skippedAudio ? true : (selectedIndex === target);

            pairButtons.forEach(function (btn, idx) {
                btn.disabled = true;
                if (idx === target) {
                    btn.classList.add('is-correct');
                } else if (!skippedAudio && idx === selectedIndex && !isCorrect) {
                    btn.classList.add('is-wrong');
                }
            });

            if (fallbackBtn) {
                fallbackBtn.disabled = true;
            }

            renderFeedback(isCorrect, skippedAudio);

            if (ttsSupported) {
                compareBox.hidden = false;
            }

            if (typeof onResult === 'function') {
                onResult({ isCorrect: isCorrect });
            }
        }

        words.forEach(function (word, idx) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fp-mp-word-btn';

            var wordLabel = document.createElement('span');
            wordLabel.className = 'fp-mp-word-text';
            wordLabel.textContent = word;

            btn.appendChild(wordLabel);
            btn.addEventListener('click', function () {
                resolveExercise(idx, false);
            });

            pairButtons.push(btn);
            pairGrid.appendChild(btn);
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        wrapper.appendChild(audioControls);

        if (!ttsSupported) {
            var fallbackBox = document.createElement('div');
            fallbackBox.className = 'fp-mp-tts-fallback';

            var fallbackText = document.createElement('p');
            fallbackText.className = 'fp-help-text';
            fallbackText.textContent = 'Tu navegador no soporta reproducción de voz (TTS). Puedes elegir una opción o continuar sin audio para ver la respuesta y el consejo.';

            fallbackBtn = document.createElement('button');
            fallbackBtn.type = 'button';
            fallbackBtn.className = 'fp-btn fp-btn-secondary';
            fallbackBtn.textContent = 'Continuar sin audio';
            fallbackBtn.addEventListener('click', function () {
                resolveExercise(target, true);
            });

            fallbackBox.appendChild(fallbackText);
            fallbackBox.appendChild(fallbackBtn);
            wrapper.appendChild(fallbackBox);
        }

        wrapper.appendChild(pairGrid);
        wrapper.appendChild(feedback);
        wrapper.appendChild(compareBox);
        container.appendChild(wrapper);
    };
})();
