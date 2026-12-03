(function () {
    'use strict';

    function normalizeAnswer(value) {
        return String(value || '')
            .trim()
            .toLowerCase()
            .replace(/\s+/g, ' ');
    }

    function matchesExpected(userInput, expectedRaw) {
        var cleanUser = normalizeAnswer(userInput);
        if (!cleanUser) {
            return false;
        }

        var expectedNorm = normalizeAnswer(expectedRaw);
        if (cleanUser === expectedNorm) {
            return true;
        }

        var compactExpected = expectedNorm.replace(/\s*\/\s*/g, '/');
        var compactUser = cleanUser.replace(/\s*\/\s*/g, '/');
        if (compactUser === compactExpected) {
            return true;
        }

        var parts = expectedNorm.split('/').map(function (part) {
            return normalizeAnswer(part);
        }).filter(Boolean);

        return parts.indexOf(cleanUser) !== -1;
    }

    function shuffleCopy(list) {
        var copy = list.slice();
        for (var i = copy.length - 1; i > 0; i -= 1) {
            var j = Math.floor(Math.random() * (i + 1));
            var tmp = copy[i];
            copy[i] = copy[j];
            copy[j] = tmp;
        }
        return copy;
    }

    function initQuiz(verbs) {
        var root = document.querySelector('[data-irregular-quiz]');
        if (!root || !Array.isArray(verbs) || verbs.length === 0) {
            return;
        }

        var baseEl = root.querySelector('[data-iv-base]');
        var meaningEl = root.querySelector('[data-iv-meaning]');
        var patternEl = root.querySelector('[data-iv-pattern]');
        var formEl = root.querySelector('[data-iv-form]');
        var pastInput = root.querySelector('[data-iv-past]');
        var partInput = root.querySelector('[data-iv-participle]');
        var nextBtn = root.querySelector('[data-iv-next]');
        var revealBtn = root.querySelector('[data-iv-reveal]');
        var resetBtn = root.querySelector('[data-iv-reset]');
        var feedbackEl = root.querySelector('[data-iv-feedback]');
        var correctEl = root.querySelector('[data-iv-correct]');
        var attemptsEl = root.querySelector('[data-iv-attempts]');
        var streakEl = root.querySelector('[data-iv-streak]');

        if (!baseEl || !formEl || !pastInput || !partInput || !feedbackEl) {
            return;
        }

        var queue = shuffleCopy(verbs);
        var currentVerb = null;
        var hasCheckedCurrent = false;
        var correctCount = 0;
        var attemptCount = 0;
        var streakCount = 0;

        function updateScores() {
            if (correctEl) {
                correctEl.textContent = String(correctCount);
            }
            if (attemptsEl) {
                attemptsEl.textContent = String(attemptCount);
            }
            if (streakEl) {
                streakEl.textContent = String(streakCount);
            }
        }

        function clearInputStates() {
            pastInput.classList.remove('is-correct', 'is-wrong');
            partInput.classList.remove('is-correct', 'is-wrong');
        }

        function setFeedback(kind, message) {
            feedbackEl.classList.remove('is-success', 'is-error', 'is-info');
            if (kind) {
                feedbackEl.classList.add('is-' + kind);
            }
            feedbackEl.textContent = message;
            feedbackEl.hidden = false;
        }

        function nextVerb(focusInput) {
            if (queue.length === 0) {
                queue = shuffleCopy(verbs);
            }
            currentVerb = queue.pop();
            hasCheckedCurrent = false;

            baseEl.textContent = currentVerb.base || '';
            if (meaningEl) {
                meaningEl.textContent = currentVerb.es ? '— ' + currentVerb.es : '';
            }
            if (patternEl) {
                patternEl.textContent = currentVerb.pattern || '';
            }

            pastInput.value = '';
            partInput.value = '';
            clearInputStates();
            feedbackEl.hidden = true;
            feedbackEl.textContent = '';

            if (focusInput) {
                pastInput.focus();
            }
        }

        formEl.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!currentVerb) {
                return;
            }

            if (hasCheckedCurrent) {
                nextVerb(true);
                return;
            }

            var pastVal = pastInput.value;
            var partVal = partInput.value;

            if (!normalizeAnswer(pastVal) && !normalizeAnswer(partVal)) {
                setFeedback('info', 'Escribe al menos el Past Simple y el Past Participle para comprobar.');
                pastInput.focus();
                return;
            }

            var pastOk = matchesExpected(pastVal, currentVerb.past);
            var partOk = matchesExpected(partVal, currentVerb.participle);

            clearInputStates();
            pastInput.classList.add(pastOk ? 'is-correct' : 'is-wrong');
            partInput.classList.add(partOk ? 'is-correct' : 'is-wrong');

            attemptCount += 1;
            hasCheckedCurrent = true;

            if (pastOk && partOk) {
                correctCount += 1;
                streakCount += 1;
                setFeedback(
                    'success',
                    '¡Correcto! ' + currentVerb.base + ' → ' + currentVerb.past + ' → ' + currentVerb.participle + '. Pulsa Enter o "Siguiente verbo" para continuar.'
                );
            } else {
                streakCount = 0;
                setFeedback(
                    'error',
                    'Revisa la conjugación: ' + currentVerb.base + ' → Past Simple: "' + currentVerb.past + '" · Past Participle: "' + currentVerb.participle + '".'
                );
            }

            updateScores();
        });

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                nextVerb(true);
            });
        }

        if (revealBtn) {
            revealBtn.addEventListener('click', function () {
                if (!currentVerb) {
                    return;
                }
                pastInput.value = currentVerb.past || '';
                partInput.value = currentVerb.participle || '';
                clearInputStates();
                hasCheckedCurrent = true;
                streakCount = 0;
                updateScores();
                setFeedback(
                    'info',
                    'Respuesta: ' + currentVerb.base + ' → ' + currentVerb.past + ' → ' + currentVerb.participle + ' (' + currentVerb.es + ').'
                );
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                correctCount = 0;
                attemptCount = 0;
                streakCount = 0;
                queue = shuffleCopy(verbs);
                updateScores();
                nextVerb(true);
            });
        }

        updateScores();
        nextVerb(false);
    }

    function initTableFilter() {
        var searchInput = document.querySelector('[data-verb-search]');
        var filterButtons = document.querySelectorAll('[data-pattern-filter]');
        var rows = document.querySelectorAll('[data-verb-row]');
        var countEl = document.querySelector('[data-verb-count]');
        var emptyEl = document.querySelector('[data-verb-empty]');

        if (!rows.length) {
            return;
        }

        var activePattern = 'all';
        var total = rows.length;

        function applyFilters() {
            var query = searchInput ? normalizeAnswer(searchInput.value) : '';
            var visible = 0;

            rows.forEach(function (row) {
                var rowSearch = row.getAttribute('data-search') || '';
                var rowPattern = row.getAttribute('data-pattern') || '';

                var matchesText = !query || rowSearch.indexOf(query) !== -1;
                var matchesPattern = activePattern === 'all' || rowPattern === activePattern;
                var show = matchesText && matchesPattern;

                row.hidden = !show;
                if (show) {
                    visible += 1;
                }
            });

            if (countEl) {
                countEl.textContent = 'Mostrando ' + visible + ' de ' + total + ' verbos.';
            }
            if (emptyEl) {
                emptyEl.hidden = visible > 0;
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activePattern = btn.getAttribute('data-pattern-filter') || 'all';
                filterButtons.forEach(function (other) {
                    other.classList.toggle('is-active', other === btn);
                });
                applyFilters();
            });
        });
    }

    function boot() {
        var dataEl = document.getElementById('fp-irregular-verbs-data');
        var verbs = [];
        if (dataEl && dataEl.textContent) {
            try {
                var parsed = JSON.parse(dataEl.textContent);
                if (Array.isArray(parsed)) {
                    verbs = parsed;
                }
            } catch (e) {
                verbs = [];
            }
        }

        initQuiz(verbs);
        initTableFilter();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
