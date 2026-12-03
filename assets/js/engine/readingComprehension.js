(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function normalizeDictWord(raw) {
        return String(raw || '')
            .trim()
            .toLowerCase()
            .replace(/^[^a-z]+|[^a-z-]+$/g, '');
    }

    function appendInteractiveText(parentEl, text) {
        var regex = /([A-Za-z]+(?:['\u2019-][A-Za-z]+)*)/g;
        var lastIndex = 0;
        var match;

        while ((match = regex.exec(text)) !== null) {
            if (match.index > lastIndex) {
                parentEl.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
            }

            var token = match[0];
            var lookup = normalizeDictWord(token.replace(/['\u2019]s$/i, ''));

            if (lookup !== '') {
                var wordBtn = document.createElement('button');
                wordBtn.type = 'button';
                wordBtn.className = 'fp-reading-word';
                wordBtn.textContent = token;
                wordBtn.setAttribute('data-vocab-word', lookup);
                wordBtn.setAttribute('title', 'Consultar "' + lookup + '" en el diccionario');
                parentEl.appendChild(wordBtn);
            } else {
                parentEl.appendChild(document.createTextNode(token));
            }

            lastIndex = match.index + token.length;
        }

        if (lastIndex < text.length) {
            parentEl.appendChild(document.createTextNode(text.slice(lastIndex)));
        }
    }

    window.FluentPaceEngine.reading_comprehension = function (container, exercise, onResult) {
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-reading-card';

        var headRow = document.createElement('div');
        headRow.className = 'fp-reading-head';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Lectura con preguntas';
        headRow.appendChild(badge);

        var passageText = String(exercise.passage || '').trim();
        var speechApi = (window.FluentPace && window.FluentPace.speech) ? window.FluentPace.speech : null;
        var isSpeaking = false;

        if (speechApi && typeof speechApi.isSupported === 'function' && speechApi.isSupported() && passageText !== '') {
            var ttsBtn = document.createElement('button');
            ttsBtn.type = 'button';
            ttsBtn.className = 'fp-btn fp-btn-secondary fp-btn-sm fp-reading-tts-btn';
            ttsBtn.textContent = 'Escuchar texto';

            var resetTtsButton = function () {
                isSpeaking = false;
                ttsBtn.textContent = 'Escuchar texto';
                ttsBtn.classList.remove('is-playing');
                ttsBtn.setAttribute('aria-pressed', 'false');
            };

            ttsBtn.setAttribute('aria-pressed', 'false');
            ttsBtn.addEventListener('click', function () {
                if (isSpeaking) {
                    if (typeof speechApi.stop === 'function') {
                        speechApi.stop();
                    }
                    resetTtsButton();
                    return;
                }

                isSpeaking = true;
                ttsBtn.textContent = 'Detener audio';
                ttsBtn.classList.add('is-playing');
                ttsBtn.setAttribute('aria-pressed', 'true');

                var started = speechApi.speak(passageText, {
                    rate: 0.95,
                    onEnd: resetTtsButton,
                    onError: resetTtsButton
                });

                if (!started) {
                    resetTtsButton();
                }
            });

            headRow.appendChild(ttsBtn);
        }

        wrapper.appendChild(headRow);

        if (exercise.title && String(exercise.title).trim() !== '') {
            var titleEl = document.createElement('h3');
            titleEl.className = 'fp-reading-title';
            titleEl.textContent = String(exercise.title).trim();
            wrapper.appendChild(titleEl);
        }

        var hintEl = document.createElement('p');
        hintEl.className = 'fp-reading-hint';
        hintEl.textContent = 'Lee el texto y responde todas las preguntas. Toca cualquier palabra en inglés para ver su significado.';
        wrapper.appendChild(hintEl);

        var passageBox = document.createElement('div');
        passageBox.className = 'fp-reading-passage';
        passageBox.setAttribute('lang', 'en');

        var paragraphs = passageText.split(/\r?\n+/).filter(function (line) {
            return line.trim() !== '';
        });

        paragraphs.forEach(function (paraText) {
            var p = document.createElement('p');
            p.className = 'fp-reading-paragraph';
            appendInteractiveText(p, paraText.trim());
            passageBox.appendChild(p);
        });

        wrapper.appendChild(passageBox);

        var questions = Array.isArray(exercise.questions) ? exercise.questions : [];
        var totalQuestions = questions.length;
        var selectedAnswers = new Array(totalQuestions).fill(null);
        var questionRefs = [];
        var submitted = false;

        var questionsList = document.createElement('div');
        questionsList.className = 'fp-reading-questions';

        var checkBtn = document.createElement('button');
        checkBtn.type = 'button';
        checkBtn.className = 'fp-btn fp-btn-primary';
        checkBtn.textContent = 'Comprobar respuestas';
        checkBtn.disabled = true;

        var statusHint = document.createElement('span');
        statusHint.className = 'fp-reading-status';

        function updateSelectionStatus() {
            var answeredCount = 0;
            for (var i = 0; i < selectedAnswers.length; i++) {
                if (selectedAnswers[i] !== null) {
                    answeredCount += 1;
                }
            }
            statusHint.textContent = 'Respondidas: ' + answeredCount + ' de ' + totalQuestions;
            checkBtn.disabled = submitted || totalQuestions === 0 || answeredCount < totalQuestions;
        }

        questions.forEach(function (question, qIndex) {
            var qCard = document.createElement('div');
            qCard.className = 'fp-reading-question';

            var qNum = document.createElement('span');
            qNum.className = 'fp-reading-q-num';
            qNum.textContent = 'Pregunta ' + (qIndex + 1) + ' de ' + totalQuestions;

            var qPrompt = document.createElement('p');
            qPrompt.className = 'fp-reading-q-prompt';
            qPrompt.textContent = String(question.prompt || '');

            var optionsList = document.createElement('div');
            optionsList.className = 'fp-options-list';

            var optionButtons = [];
            var options = Array.isArray(question.options) ? question.options : [];

            options.forEach(function (optText, optIndex) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'fp-option-btn';
                btn.textContent = String(optText);
                btn.setAttribute('aria-pressed', 'false');

                btn.addEventListener('click', function () {
                    if (submitted) {
                        return;
                    }
                    selectedAnswers[qIndex] = optIndex;
                    optionButtons.forEach(function (otherBtn, otherIdx) {
                        var isSel = otherIdx === optIndex;
                        otherBtn.classList.toggle('is-selected', isSel);
                        otherBtn.setAttribute('aria-pressed', isSel ? 'true' : 'false');
                    });
                    updateSelectionStatus();
                });

                optionButtons.push(btn);
                optionsList.appendChild(btn);
            });

            var qFeedback = document.createElement('div');
            qFeedback.className = 'fp-feedback-box fp-reading-q-feedback';
            qFeedback.hidden = true;

            qCard.appendChild(qNum);
            qCard.appendChild(qPrompt);
            qCard.appendChild(optionsList);
            qCard.appendChild(qFeedback);
            questionsList.appendChild(qCard);

            questionRefs.push({
                question: question,
                buttons: optionButtons,
                feedback: qFeedback
            });
        });

        wrapper.appendChild(questionsList);

        var actionsRow = document.createElement('div');
        actionsRow.className = 'fp-reading-actions';
        actionsRow.appendChild(checkBtn);
        actionsRow.appendChild(statusHint);
        wrapper.appendChild(actionsRow);

        var summaryBox = document.createElement('div');
        summaryBox.className = 'fp-feedback-box fp-reading-summary';
        summaryBox.hidden = true;
        wrapper.appendChild(summaryBox);

        updateSelectionStatus();

        checkBtn.addEventListener('click', function () {
            if (submitted || totalQuestions === 0) {
                return;
            }
            submitted = true;
            checkBtn.disabled = true;

            var correctQuestions = 0;

            questionRefs.forEach(function (ref, qIndex) {
                var chosen = selectedAnswers[qIndex];
                var correctIdx = typeof ref.question.answer === 'number' ? ref.question.answer : 0;
                var qCorrect = chosen === correctIdx;

                if (qCorrect) {
                    correctQuestions += 1;
                }

                ref.buttons.forEach(function (btn, optIdx) {
                    btn.disabled = true;
                    btn.classList.remove('is-selected');
                    if (optIdx === correctIdx) {
                        btn.classList.add('is-correct');
                    } else if (optIdx === chosen && !qCorrect) {
                        btn.classList.add('is-wrong');
                    }
                });

                ref.feedback.hidden = false;
                ref.feedback.className = 'fp-feedback-box fp-reading-q-feedback ' + (qCorrect ? 'is-correct' : 'is-wrong');
                ref.feedback.textContent = '';

                var heading = document.createElement('strong');
                heading.textContent = qCorrect ? '¡Correcto! ' : 'Incorrecto. ';

                var exp = document.createElement('span');
                exp.textContent = String(ref.question.explanation || '');

                ref.feedback.appendChild(heading);
                ref.feedback.appendChild(exp);
            });

            var ratio = correctQuestions / totalQuestions;
            var isCorrect = ratio >= 0.6;
            var pct = Math.round(ratio * 100);

            summaryBox.hidden = false;
            summaryBox.className = 'fp-feedback-box fp-reading-summary ' + (isCorrect ? 'is-correct' : 'is-wrong');
            summaryBox.textContent = '';

            var sumHeading = document.createElement('strong');
            sumHeading.textContent = isCorrect ? '¡Buena comprensión lectora! ' : 'Sigue practicando la lectura. ';

            var sumText = document.createElement('span');
            sumText.textContent = 'Acertaste ' + correctQuestions + ' de ' + totalQuestions + ' preguntas (' + pct + '%).';

            summaryBox.appendChild(sumHeading);
            summaryBox.appendChild(sumText);

            if (typeof onResult === 'function') {
                onResult({
                    isCorrect: isCorrect,
                    detail: {
                        correctQuestions: correctQuestions,
                        totalQuestions: totalQuestions
                    }
                });
            }
        });

        container.appendChild(wrapper);
    };
})();
