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
        "it's": "it is",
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
        "hasn't": "has not",
        "hadnt": "had not",
        "hadn't": "had not",
        "cant": "can not",
        "can't": "can not",
        "cannot": "can not",
        "couldnt": "could not",
        "couldn't": "could not",
        "wouldnt": "would not",
        "wouldn't": "would not",
        "shouldnt": "should not",
        "shouldn't": "should not",
        "i'll": "i will",
        "you'll": "you will",
        "he'll": "he will",
        "she'll": "she will",
        "we'll": "we will",
        "they'll": "they will",
        "i've": "i have",
        "you've": "you have",
        "we've": "we have",
        "they've": "they have",
        "that's": "that is",
        "there's": "there is",
        "what's": "what is",
        "who's": "who is",
        "let's": "let us"
    };

    function normalizeAnswer(raw) {
        var text = String(raw || '')
            .replace(/[\u2018\u2019]/g, "'")
            .toLowerCase()
            .trim()
            .replace(/[.!?]+$/g, '')
            .trim()
            .replace(/\s+/g, ' ');

        if (text === '') {
            return '';
        }

        var tokens = text.split(' ').map(function (token) {
            return CONTRACTION_MAP[token] || token;
        });

        return tokens.join(' ').replace(/\s+/g, ' ').trim();
    }

    window.FluentPaceEngine.sentence_transform = function (container, exercise, onResult) {
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-transform-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Transformar oración';

        var instruction = document.createElement('p');
        instruction.className = 'fp-exercise-prompt';
        instruction.textContent = String(exercise.instruction || 'Transforma la siguiente oración:');

        var sourceBox = document.createElement('div');
        sourceBox.className = 'fp-transform-source';

        var sourceLabel = document.createElement('span');
        sourceLabel.className = 'fp-transform-source-label';
        sourceLabel.textContent = 'Oración original';

        var sourceText = document.createElement('p');
        sourceText.className = 'fp-transform-source-text';
        sourceText.textContent = String(exercise.source || '');

        sourceBox.appendChild(sourceLabel);
        sourceBox.appendChild(sourceText);

        var inputGroup = document.createElement('div');
        inputGroup.className = 'fp-transform-input-group';

        var inputId = 'fp-transform-input-' + Math.random().toString(36).slice(2, 8);
        var inputLabel = document.createElement('label');
        inputLabel.className = 'fp-transform-input-label';
        inputLabel.htmlFor = inputId;
        inputLabel.textContent = 'Escribe tu respuesta:';

        var input = document.createElement('input');
        input.type = 'text';
        input.id = inputId;
        input.className = 'fp-transform-input';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.placeholder = 'Escribe la oración transformada...';
        input.setAttribute('aria-label', 'Oración transformada');

        inputGroup.appendChild(inputLabel);
        inputGroup.appendChild(input);

        var actions = document.createElement('div');
        actions.className = 'fp-actions fp-transform-actions';

        var checkBtn = document.createElement('button');
        checkBtn.type = 'button';
        checkBtn.className = 'fp-btn fp-btn-primary fp-transform-btn';
        checkBtn.textContent = 'Comprobar';
        actions.appendChild(checkBtn);

        var hintText = document.createElement('p');
        hintText.className = 'fp-help-text fp-transform-hint';
        hintText.hidden = true;

        var hintValue = typeof exercise.hint === 'string' ? exercise.hint.trim() : '';
        if (hintValue !== '') {
            var hintBtn = document.createElement('button');
            hintBtn.type = 'button';
            hintBtn.className = 'fp-btn fp-btn-secondary fp-transform-btn';
            hintBtn.textContent = 'Ver pista';
            hintBtn.setAttribute('aria-expanded', 'false');
            hintBtn.addEventListener('click', function () {
                var willShow = hintText.hidden;
                hintText.hidden = !willShow;
                hintBtn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
                hintBtn.textContent = willShow ? 'Ocultar pista' : 'Ver pista';
                if (willShow) {
                    hintText.textContent = 'Pista: ' + hintValue;
                }
            });
            actions.appendChild(hintBtn);
        }

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;
        feedback.setAttribute('role', 'status');
        feedback.setAttribute('aria-live', 'polite');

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

            input.classList.add(isCorrect ? 'is-correct' : 'is-wrong');

            feedback.hidden = false;
            feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');

            if (isCorrect) {
                feedback.textContent = '¡Exacto! Tu transformación es correcta.';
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
        wrapper.appendChild(sourceBox);
        wrapper.appendChild(inputGroup);
        wrapper.appendChild(actions);
        wrapper.appendChild(hintText);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
