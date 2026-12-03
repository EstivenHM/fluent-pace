(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    window.FluentPaceEngine.multiple_choice = function (container, exercise, onResult, options) {
        var support = (options && options.spanishSupport) ? options.spanishSupport : {};
        var hideSpanish = Boolean(support.hide_spanish);
        var collapsibleSpanish = Boolean(support.collapsible_spanish);

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Opción múltiple';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = exercise.prompt || '';

        var optionsList = document.createElement('div');
        optionsList.className = 'fp-options-list';

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var options = Array.isArray(exercise.options) ? exercise.options : [];
        var correctIndex = typeof exercise.answer === 'number' ? exercise.answer : 0;
        var answered = false;

        options.forEach(function (optionText, index) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fp-option-btn';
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

                feedback.hidden = false;
                feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');

                var heading = document.createElement('strong');
                heading.textContent = isCorrect ? '¡Correcto!' : 'Incorrecto.';

                feedback.textContent = '';
                feedback.appendChild(heading);

                var explanationText = String(exercise.explanation || '').trim();
                if (explanationText && !hideSpanish) {
                    if (collapsibleSpanish) {
                        var revealWrap = document.createElement('div');
                        revealWrap.className = 'fp-es-reveal-wrap';
                        revealWrap.style.marginTop = '0.45rem';

                        var revealBtn = document.createElement('button');
                        revealBtn.type = 'button';
                        revealBtn.className = 'fp-btn fp-btn-secondary fp-btn-sm';
                        revealBtn.textContent = 'Ver explicación en español';

                        var hiddenExp = document.createElement('span');
                        hiddenExp.textContent = explanationText;
                        hiddenExp.hidden = true;

                        revealBtn.addEventListener('click', function () {
                            hiddenExp.hidden = !hiddenExp.hidden;
                            revealBtn.textContent = hiddenExp.hidden
                                ? 'Ver explicación en español'
                                : 'Ocultar explicación';
                        });

                        revealWrap.appendChild(revealBtn);
                        revealWrap.appendChild(hiddenExp);
                        feedback.appendChild(revealWrap);
                    } else {
                        heading.textContent = isCorrect ? '¡Correcto! ' : 'Incorrecto. ';
                        var explanation = document.createElement('span');
                        explanation.textContent = explanationText;
                        feedback.appendChild(explanation);
                    }
                }

                onResult({ isCorrect: isCorrect });
            });

            optionsList.appendChild(btn);
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        wrapper.appendChild(optionsList);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
