(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    var SRS_QUALITY_MAP = {
        again: 1,
        hard: 3,
        good: 4,
        easy: 5
    };

    var SRS_BUTTONS = [
        { rating: 'again', label: 'Otra vez', className: 'fp-btn fp-btn-secondary' },
        { rating: 'hard', label: 'Difícil', className: 'fp-btn fp-btn-secondary' },
        { rating: 'good', label: 'Bien', className: 'fp-btn fp-btn-primary' },
        { rating: 'easy', label: 'Fácil', className: 'fp-btn fp-btn-primary' }
    ];

    function computeSm2Preview(rating, easeFactor, intervalDays, repetitions) {
        var q = SRS_QUALITY_MAP[rating] || 4;
        var ef = Number(easeFactor);
        if (!Number.isFinite(ef) || ef <= 0) {
            ef = 2.5;
        }
        ef = Math.max(1.3, ef);

        var prevInterval = Math.max(0, parseInt(intervalDays, 10) || 0);
        var reps = Math.max(0, parseInt(repetitions, 10) || 0);

        var delta = 0.1 - (5 - q) * (0.08 + (5 - q) * 0.02);
        var newEase = Math.round(Math.max(1.3, ef + delta) * 100) / 100;

        var newInterval;
        var status;

        if (q < 3) {
            newInterval = 1;
            status = 'review_later';
        } else {
            if (reps === 0) {
                newInterval = q === 5 ? 4 : 1;
            } else if (reps === 1) {
                if (q === 3) {
                    newInterval = 4;
                } else if (q === 5) {
                    newInterval = 8;
                } else {
                    newInterval = 6;
                }
            } else {
                var base = Math.max(1, prevInterval);
                if (q === 3) {
                    newInterval = Math.max(1, Math.round(base * 1.2));
                } else if (q === 5) {
                    var goodInterval = Math.max(1, Math.round(base * newEase));
                    newInterval = Math.max(goodInterval + 1, Math.round(goodInterval * 1.3));
                } else {
                    newInterval = Math.max(1, Math.round(base * newEase));
                }
            }

            newInterval = Math.min(3650, Math.max(1, newInterval));
            status = (newInterval >= 6 || q === 5) ? 'mastered' : 'review_later';
        }

        return {
            ease_factor: newEase,
            interval_days: newInterval,
            status: status
        };
    }

    function formatIntervalHint(days) {
        if (days <= 1) {
            return '1 día';
        }
        return String(days) + ' días';
    }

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

        var srsConfig = (exercise && exercise.srs && exercise.srs.enabled) ? exercise.srs : null;
        var actionButtons = [];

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

        function disableAllActionButtons() {
            actionButtons.forEach(function (btn) {
                btn.disabled = true;
            });
        }

        function markStatus(status, label, qualityRating, srsResult) {
            if (chosen) {
                return;
            }
            chosen = true;
            disableAllActionButtons();
            statusFeedback.hidden = false;
            statusFeedback.textContent = 'Marcada como: ' + label;

            var flashcardResult = {
                word: String(exercise.word || ''),
                meaning: String(exercise.meaning || ''),
                status: status
            };
            if (qualityRating) {
                flashcardResult.quality = qualityRating;
            }
            if (srsResult) {
                flashcardResult.srs = srsResult;
            }

            onResult({
                isCorrect: true,
                flashcard: flashcardResult
            });
        }

        if (srsConfig) {
            SRS_BUTTONS.forEach(function (btnDef) {
                var preview = computeSm2Preview(
                    btnDef.rating,
                    srsConfig.easeFactor,
                    srsConfig.intervalDays,
                    srsConfig.repetitions
                );
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = btnDef.className;
                btn.setAttribute('data-srs-rating', btnDef.rating);
                btn.textContent = btnDef.label + ' (' + formatIntervalHint(preview.interval_days) + ')';
                btn.addEventListener('click', function () {
                    markStatus(
                        preview.status,
                        btnDef.label + ' · próximo repaso en ' + formatIntervalHint(preview.interval_days),
                        btnDef.rating,
                        preview
                    );
                });
                actionButtons.push(btn);
                actions.appendChild(btn);
            });
        } else {
            var reviewBtn = document.createElement('button');
            reviewBtn.type = 'button';
            reviewBtn.className = 'fp-btn fp-btn-secondary';
            reviewBtn.textContent = 'Repasar luego';

            var masteredBtn = document.createElement('button');
            masteredBtn.type = 'button';
            masteredBtn.className = 'fp-btn fp-btn-primary';
            masteredBtn.textContent = 'Dominada';

            reviewBtn.addEventListener('click', function () {
                markStatus('review_later', 'Repasar luego');
            });

            masteredBtn.addEventListener('click', function () {
                markStatus('mastered', 'Dominada');
            });

            actionButtons.push(reviewBtn, masteredBtn);
            actions.appendChild(reviewBtn);
            actions.appendChild(masteredBtn);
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
        var srsEnabled = Boolean(payload.srsEnabled);
        var syncBtn = document.querySelector('[data-fc-sync-btn]');
        var syncStatus = document.querySelector('[data-fc-sync-status]');
        var addForm = document.querySelector('[data-fc-add-form]');
        var countDueEl = document.querySelector('[data-fc-count-due]');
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

        function updateCounters(counts, dueCount) {
            if (countDueEl && (typeof dueCount === 'number' || (counts && typeof counts.due === 'number'))) {
                var nextDue = typeof dueCount === 'number' ? dueCount : counts.due;
                countDueEl.textContent = String(nextDue || 0);
            }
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
                updateCounters(result.counts, result.due_count);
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
            var progressText = 'Tarjeta ' + (index + 1) + ' de ' + cards.length + ' · Nivel ' + (current.cefr_level || 'A1');
            if (srsEnabled) {
                if (current.is_due !== false) {
                    progressText += ' · Para repasar hoy';
                } else if (current.next_review_at) {
                    progressText += ' · Próximo repaso: ' + current.next_review_at;
                }
            }
            progress.textContent = progressText;
            stage.appendChild(progress);

            var exerciseConfig = {
                word: current.word,
                meaning: current.translation_hint || 'Sin traducción guardada',
                example: ''
            };

            if (srsEnabled) {
                var currentInterval = parseInt(current.interval_days, 10) || 0;
                exerciseConfig.srs = {
                    enabled: true,
                    easeFactor: typeof current.ease_factor === 'number' ? current.ease_factor : 2.5,
                    intervalDays: currentInterval,
                    repetitions: currentInterval > 0 ? Math.max(1, parseInt(current.review_count, 10) || 1) : 0
                };
            }

            window.FluentPaceEngine.flashcard(
                stage,
                exerciseConfig,
                function (result) {
                    if (result && result.flashcard) {
                        var key = String(current.word).toLowerCase();
                        var queued = {
                            word: current.word,
                            translation_hint: current.translation_hint || '',
                            cefr_level: current.cefr_level || 'A1',
                            status: result.flashcard.status
                        };
                        if (srsEnabled && result.flashcard.quality) {
                            queued.quality = result.flashcard.quality;
                        }
                        pendingQueue[key] = queued;
                        current.status = result.flashcard.status;
                        current.review_count = (parseInt(current.review_count, 10) || 0) + 1;
                        if (srsEnabled && result.flashcard.srs) {
                            current.ease_factor = result.flashcard.srs.ease_factor;
                            current.interval_days = result.flashcard.srs.interval_days;
                            current.is_due = false;
                        }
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
                if (srsEnabled) {
                    newItem.ease_factor = 2.5;
                    newItem.interval_days = 0;
                    newItem.next_review_at = null;
                    newItem.is_due = true;
                    newItem.review_count = 1;
                }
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
