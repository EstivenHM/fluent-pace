(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    window.FluentPaceEngine.error_spotting = function (container, exercise, onResult) {
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-error-spotting';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Encontrar el error';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = exercise.prompt || 'Toca la palabra que contiene el error:';

        var sentenceBox = document.createElement('div');
        sentenceBox.className = 'fp-error-sentence';
        sentenceBox.setAttribute('role', 'group');
        sentenceBox.setAttribute('aria-label', 'Palabras de la oración');

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var rawSentence = typeof exercise.sentence === 'string' ? exercise.sentence.trim() : '';
        var tokens = rawSentence ? rawSentence.split(/\s+/) : [];
        var errorIndex = typeof exercise.error_index === 'number' ? exercise.error_index : -1;
        var correctionText = typeof exercise.correction === 'string' ? exercise.correction : '';
        var explanationText = typeof exercise.explanation === 'string' ? exercise.explanation : '';
        var answered = false;

        tokens.forEach(function (tokenText, index) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fp-error-word';
            btn.textContent = String(tokenText);

            btn.addEventListener('click', function () {
                if (answered) {
                    return;
                }
                answered = true;

                var isCorrect = index === errorIndex;
                var allButtons = sentenceBox.querySelectorAll('button');
                allButtons.forEach(function (itemBtn, itemIndex) {
                    itemBtn.disabled = true;
                    if (itemIndex === errorIndex) {
                        itemBtn.classList.add(isCorrect ? 'is-correct' : 'is-error-reveal');
                    } else if (itemIndex === index && !isCorrect) {
                        itemBtn.classList.add('is-wrong');
                    }
                });

                feedback.hidden = false;
                feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');
                feedback.textContent = '';

                var heading = document.createElement('strong');
                heading.textContent = isCorrect ? '¡Correcto! ' : 'Incorrecto. ';
                feedback.appendChild(heading);

                if (correctionText) {
                    var correctionRow = document.createElement('div');
                    correctionRow.className = 'fp-error-correction';

                    var corrLabel = document.createElement('span');
                    corrLabel.textContent = 'Corrección: ';
                    correctionRow.appendChild(corrLabel);

                    if (errorIndex >= 0 && errorIndex < tokens.length) {
                        var oldWord = document.createElement('del');
                        oldWord.className = 'fp-error-old';
                        oldWord.textContent = String(tokens[errorIndex]);
                        correctionRow.appendChild(oldWord);

                        var arrow = document.createElement('span');
                        arrow.className = 'fp-error-arrow';
                        arrow.textContent = ' → ';
                        correctionRow.appendChild(arrow);
                    }

                    var newWord = document.createElement('strong');
                    newWord.className = 'fp-error-new';
                    newWord.textContent = correctionText;
                    correctionRow.appendChild(newWord);

                    feedback.appendChild(correctionRow);
                }

                if (explanationText) {
                    var explanation = document.createElement('p');
                    explanation.className = 'fp-error-explanation';
                    explanation.textContent = explanationText;
                    feedback.appendChild(explanation);
                }

                onResult({
                    isCorrect: isCorrect,
                    detail: {
                        selectedIndex: index,
                        errorIndex: errorIndex
                    }
                });
            });

            sentenceBox.appendChild(btn);
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        wrapper.appendChild(sentenceBox);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
