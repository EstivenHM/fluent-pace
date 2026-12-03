(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    var CONTRACTION_MAP = {
        "im": "i am",
        "i'm": "i am",
        "youre": "you are",
        "you're": "you are",
        "hes": "he is",
        "he's": "he is",
        "shes": "she is",
        "she's": "she is",
        "its": "it is",
        "it's": "it is",
        "were": "we are",
        "we're": "we are",
        "theyre": "they are",
        "they're": "they are",
        "dont": "do not",
        "don't": "do not",
        "doesnt": "does not",
        "doesn't": "does not",
        "didnt": "did not",
        "did'nt": "did not",
        "didn't": "did not",
        "isnt": "is not",
        "isn't": "is not",
        "arent": "are not",
        "aren't": "are not",
        "wasnt": "was not",
        "wasn't": "was not",
        "werent": "were not",
        "weren't": "were not",
        "wont": "will not",
        "won't": "will not",
        "havent": "have not",
        "haven't": "have not",
        "hasnt": "has not",
        "hasn't": "has not"
    };

    function normalizeAnswer(raw) {
        var text = String(raw || '')
            .replace(/[\u2018\u2019]/g, "'")
            .toLowerCase()
            .trim()
            .replace(/\s+/g, ' ');

        return CONTRACTION_MAP[text] || text;
    }

    window.FluentPaceEngine.fill_blanks = function (container, exercise, onResult, options) {
        var support = (options && options.spanishSupport) ? options.spanishSupport : {};
        var hideSpanish = Boolean(support.hide_spanish);

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Completar espacio';

        var instruction = document.createElement('p');
        instruction.className = 'fp-exercise-prompt';
        instruction.textContent = 'Escribe la palabra o forma verbal que completa la oración:';

        var sentenceBox = document.createElement('div');
        sentenceBox.className = 'fp-blank-sentence';

        var sentence = String(exercise.sentence || '___');
        var parts = sentence.split('___');
        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'fp-blank-input';
        input.autocomplete = 'off';
        input.setAttribute('aria-label', 'Espacio para completar');

        var beforeSpan = document.createElement('span');
        beforeSpan.textContent = parts[0] || '';
        sentenceBox.appendChild(beforeSpan);
        sentenceBox.appendChild(input);

        if (parts.length > 1) {
            var afterSpan = document.createElement('span');
            afterSpan.textContent = parts.slice(1).join('___');
            sentenceBox.appendChild(afterSpan);
        }

        var actions = document.createElement('div');
        actions.className = 'fp-actions';

        var checkBtn = document.createElement('button');
        checkBtn.type = 'button';
        checkBtn.className = 'fp-btn fp-btn-primary';
        checkBtn.textContent = 'Comprobar';
        actions.appendChild(checkBtn);

        var hintText = document.createElement('p');
        hintText.className = 'fp-help-text';
        hintText.hidden = true;

        if (exercise.hint && !hideSpanish) {
            var hintBtn = document.createElement('button');
            hintBtn.type = 'button';
            hintBtn.className = 'fp-btn fp-btn-secondary';
            hintBtn.textContent = 'Ver pista';
            hintBtn.addEventListener('click', function () {
                hintText.hidden = !hintText.hidden;
                hintText.textContent = 'Pista: ' + exercise.hint;
            });
            actions.appendChild(hintBtn);
        }

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var submitted = false;
        var accepted = Array.isArray(exercise.accepted_answers) ? exercise.accepted_answers : [];

        function evaluate() {
            if (submitted) {
                return;
            }
            var userValue = normalizeAnswer(input.value);
            if (userValue === '') {
                input.focus();
                return;
            }

            submitted = true;
            input.disabled = true;
            checkBtn.disabled = true;

            var isCorrect = accepted.some(function (candidate) {
                return normalizeAnswer(candidate) === userValue;
            });

            feedback.hidden = false;
            feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');

            if (isCorrect) {
                feedback.textContent = '¡Exacto! Tu respuesta es correcta.';
            } else {
                feedback.textContent = 'Respuesta esperada: ' + accepted.join(' / ');
            }

            onResult({ isCorrect: isCorrect });
        }

        checkBtn.addEventListener('click', evaluate);
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                evaluate();
            }
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(instruction);
        wrapper.appendChild(sentenceBox);
        wrapper.appendChild(actions);
        wrapper.appendChild(hintText);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
