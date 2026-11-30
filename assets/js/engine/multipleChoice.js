(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    window.FluentPaceEngine.multiple_choice = function (container, exercise, onResult) {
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
                heading.textContent = isCorrect ? '¡Correcto! ' : 'Incorrecto. ';

                var explanation = document.createElement('span');
                explanation.textContent = exercise.explanation || '';

                feedback.textContent = '';
                feedback.appendChild(heading);
                feedback.appendChild(explanation);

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
