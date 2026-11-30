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

        var dictBtn = document.createElement('button');
        dictBtn.type = 'button';
        dictBtn.className = 'fp-vocab-chip';
        dictBtn.style.marginTop = '0.5rem';
        dictBtn.setAttribute('data-vocab-word', String(exercise.word || ''));
        dictBtn.textContent = 'Ver fonética y audio';
        dictBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            if (window.FluentPaceDictionary && typeof window.FluentPaceDictionary.open === 'function') {
                window.FluentPaceDictionary.open(String(exercise.word || ''));
            }
        });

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
        if (exercise.word) {
            card.appendChild(dictBtn);
        }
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

        card.addEventListener('click', function (event) {
            if (event.target && event.target.closest('[data-vocab-word]')) {
                return;
            }
            revealCard();
        });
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

    function initFlashcardsPage() {
        var payloadNode = document.getElementById('fp-flashcards-payload');
        var stage = document.querySelector('[data-fc-stage]');
        if (!payloadNode || !stage) {
            return;
        }

        var payload;
        try {
            payload = JSON.parse(payloadNode.textContent || '{}');
        } catch (err) {
            return;
        }

        var cards = Array.isArray(payload.cards) ? payload.cards : [];
        var syncBtn = document.querySelector('[data-fc-sync-btn]');
        var syncStatus = document.querySelector('[data-fc-sync-status]');
        var addForm = document.querySelector('[data-fc-add-form]');
        var countReviewEl = document.querySelector('[data-fc-count-review]');
        var countMasteredEl = document.querySelector('[data-fc-count-mastered]');
        var countTotalEl = document.querySelector('[data-fc-count-total]');

        var index = 0;
        var pendingQueue = {};

        function pendingCount() {
            return Object.keys(pendingQueue).length;
        }

        function refreshSyncButton() {
            if (!syncBtn) {
                return;
            }
            var count = pendingCount();
            syncBtn.hidden = count === 0;
            syncBtn.textContent = 'Guardar cambios (' + count + ')';
        }

        function updateCounters(counts) {
            if (!counts) {
                return;
            }
            if (countReviewEl) {
                countReviewEl.textContent = String(counts.review_later || 0);
            }
            if (countMasteredEl) {
                countMasteredEl.textContent = String(counts.mastered || 0);
            }
            if (countTotalEl) {
                countTotalEl.textContent = String(counts.total || 0);
            }
        }

        async function flushSync(customItems) {
            var items = customItems || Object.keys(pendingQueue).map(function (key) {
                return pendingQueue[key];
            });
            if (items.length === 0) {
                return;
            }

            if (syncBtn) {
                syncBtn.disabled = true;
            }
            if (syncStatus) {
                syncStatus.textContent = 'Sincronizando tarjetas...';
            }

            try {
                var result = await window.FluentPace.apiPost(payload.syncUrl, { items: items });
                if (!customItems) {
                    pendingQueue = {};
                }
                refreshSyncButton();
                updateCounters(result.counts);
                if (syncStatus) {
                    syncStatus.textContent = 'Se sincronizaron ' + (result.synced || items.length) + ' tarjeta(s) correctamente.';
                }
            } catch (err) {
                if (syncStatus) {
                    syncStatus.textContent = err.message || 'Error al guardar cambios.';
                }
            } finally {
                if (syncBtn) {
                    syncBtn.disabled = false;
                }
            }
        }

        function renderDeckCard() {
            if (cards.length === 0) {
                return;
            }

            stage.textContent = '';

            if (index >= cards.length) {
                var doneBox = document.createElement('div');
                doneBox.className = 'fp-summary-card';

                var doneText = document.createElement('p');
                doneText.className = 'fp-exercise-prompt';
                doneText.textContent = '¡Terminaste la ronda de ' + cards.length + ' tarjetas!';

                var restartBtn = document.createElement('button');
                restartBtn.type = 'button';
                restartBtn.className = 'fp-btn fp-btn-secondary';
                restartBtn.style.marginTop = '1rem';
                restartBtn.textContent = 'Repasar mazo otra vez';
                restartBtn.addEventListener('click', function () {
                    index = 0;
                    renderDeckCard();
                });

                doneBox.appendChild(doneText);
                doneBox.appendChild(restartBtn);
                stage.appendChild(doneBox);

                if (pendingCount() > 0) {
                    flushSync();
                }
                return;
            }

            var current = cards[index];
            var progress = document.createElement('p');
            progress.className = 'fp-help-text';
            progress.textContent = 'Tarjeta ' + (index + 1) + ' de ' + cards.length + ' · Nivel ' + (current.cefr_level || 'A1');
            stage.appendChild(progress);

            window.FluentPaceEngine.flashcard(
                stage,
                {
                    word: current.word,
                    meaning: current.translation_hint || 'Sin traducción guardada',
                    example: ''
                },
                function (result) {
                    if (result && result.flashcard) {
                        var key = String(current.word).toLowerCase();
                        pendingQueue[key] = {
                            word: current.word,
                            translation_hint: current.translation_hint || '',
                            cefr_level: current.cefr_level || 'A1',
                            status: result.flashcard.status
                        };
                        current.status = result.flashcard.status;
                        refreshSyncButton();
                    }
                    index += 1;
                    renderDeckCard();
                }
            );
        }

        if (syncBtn) {
            syncBtn.addEventListener('click', function () {
                flushSync();
            });
        }

        if (addForm) {
            addForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                var wordInput = addForm.querySelector('[name="word"]');
                var hintInput = addForm.querySelector('[name="translation_hint"]');
                var levelSelect = addForm.querySelector('[name="cefr_level"]');

                var newItem = {
                    word: (wordInput.value || '').trim(),
                    translation_hint: (hintInput.value || '').trim(),
                    cefr_level: levelSelect.value || 'A1',
                    status: 'review_later'
                };
                if (!newItem.word) {
                    return;
                }

                await flushSync([newItem]);
                cards.unshift(newItem);
                index = 0;
                renderDeckCard();
                addForm.reset();
            });
        }

        renderDeckCard();
    }

    document.addEventListener('DOMContentLoaded', initFlashcardsPage);
})();
