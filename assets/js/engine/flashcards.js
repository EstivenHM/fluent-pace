(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    window.FluentPaceEngine.flashcard = function (container, exercise, onResult) {
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge fp-badge-accent';
        badge.textContent = 'Flashcard de vocabulario';

        var card = document.createElement('div');
        card.className = 'fp-flashcard-box';
        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        card.setAttribute('aria-expanded', 'false');

        var wordEl = document.createElement('p');
        wordEl.className = 'fp-flashcard-word';
        wordEl.textContent = exercise.word || '';

        var tapHint = document.createElement('p');
        tapHint.className = 'fp-help-text';
        tapHint.textContent = 'Toca la tarjeta para ver el significado y ejemplo';

        var back = document.createElement('div');
        back.className = 'fp-flashcard-back';
        back.hidden = true;

        var meaningEl = document.createElement('p');
        meaningEl.style.margin = '0 0 0.4rem';
        meaningEl.style.fontWeight = '700';
        meaningEl.textContent = exercise.meaning || '';

        var exampleEl = document.createElement('p');
        exampleEl.className = 'fp-card-text';
        exampleEl.textContent = exercise.example || '';

        back.appendChild(meaningEl);
        if (exercise.example) {
            back.appendChild(exampleEl);
        }

        card.appendChild(wordEl);
        card.appendChild(tapHint);
        card.appendChild(back);

        var actions = document.createElement('div');
        actions.className = 'fp-actions';
        actions.hidden = true;

        var reviewBtn = document.createElement('button');
        reviewBtn.type = 'button';
        reviewBtn.className = 'fp-btn fp-btn-secondary';
        reviewBtn.textContent = 'Repasar luego';

        var masteredBtn = document.createElement('button');
        masteredBtn.type = 'button';
        masteredBtn.className = 'fp-btn fp-btn-primary';
        masteredBtn.textContent = 'Dominada';

        actions.appendChild(reviewBtn);
        actions.appendChild(masteredBtn);

        var statusFeedback = document.createElement('div');
        statusFeedback.className = 'fp-feedback-box is-correct';
        statusFeedback.hidden = true;

        var chosen = false;

        function revealCard() {
            if (!back.hidden) {
                return;
            }
            back.hidden = false;
            tapHint.hidden = true;
            actions.hidden = false;
            card.setAttribute('aria-expanded', 'true');
        }

        function markStatus(status, label) {
            if (chosen) {
                return;
            }
            chosen = true;
            reviewBtn.disabled = true;
            masteredBtn.disabled = true;
            statusFeedback.hidden = false;
            statusFeedback.textContent = 'Marcada como: ' + label;

            onResult({
                isCorrect: true,
                flashcard: {
                    word: String(exercise.word || ''),
                    meaning: String(exercise.meaning || ''),
                    status: status
                }
            });
        }

        card.addEventListener('click', revealCard);
        card.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                revealCard();
            }
        });

        reviewBtn.addEventListener('click', function () {
            markStatus('review_later', 'Repasar luego');
        });

        masteredBtn.addEventListener('click', function () {
            markStatus('mastered', 'Dominada');
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(card);
        wrapper.appendChild(actions);
        wrapper.appendChild(statusFeedback);
        container.appendChild(wrapper);
    };
})();
