(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function shuffleItems(items) {
        var list = items.slice();
        if (list.length <= 1) {
            return list;
        }

        for (var i = list.length - 1; i > 0; i--) {
            var j = Math.floor(Math.random() * (i + 1));
            var temp = list[i];
            list[i] = list[j];
            list[j] = temp;
        }

        var sameOrder = list.every(function (item, idx) {
            return item.pairId === idx;
        });
        if (sameOrder) {
            var first = list[0];
            list[0] = list[1];
            list[1] = first;
        }

        return list;
    }

    window.FluentPaceEngine.matching_pairs = function (container, exercise, onResult) {
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-matching-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Emparejar parejas';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = exercise.prompt || 'Empareja cada palabra en inglés con su traducción al español.';

        var rawPairs = Array.isArray(exercise.pairs) ? exercise.pairs : [];
        var validPairs = rawPairs.filter(function (pair) {
            return pair && typeof pair.en === 'string' && typeof pair.es === 'string';
        });
        var totalPairs = validPairs.length;

        var statusBar = document.createElement('div');
        statusBar.className = 'fp-matching-status';

        var progressText = document.createElement('span');
        progressText.className = 'fp-matching-stat';

        var mistakesText = document.createElement('span');
        mistakesText.className = 'fp-matching-stat';

        statusBar.appendChild(progressText);
        statusBar.appendChild(mistakesText);

        var grid = document.createElement('div');
        grid.className = 'fp-matching-grid';

        var enCol = document.createElement('div');
        enCol.className = 'fp-matching-col';
        enCol.setAttribute('aria-label', 'Columna en inglés');

        var enHeading = document.createElement('div');
        enHeading.className = 'fp-matching-col-title';
        enHeading.textContent = 'Inglés';
        enCol.appendChild(enHeading);

        var esCol = document.createElement('div');
        esCol.className = 'fp-matching-col';
        esCol.setAttribute('aria-label', 'Columna en español');

        var esHeading = document.createElement('div');
        esHeading.className = 'fp-matching-col-title';
        esHeading.textContent = 'Español';
        esCol.appendChild(esHeading);

        grid.appendChild(enCol);
        grid.appendChild(esCol);

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var enItems = shuffleItems(validPairs.map(function (pair, idx) {
            return { pairId: idx, text: pair.en };
        }));
        var esItems = shuffleItems(validPairs.map(function (pair, idx) {
            return { pairId: idx, text: pair.es };
        }));

        var matchedCount = 0;
        var mistakes = 0;
        var completed = false;
        var busy = false;
        var selectedEn = null;
        var selectedEs = null;

        function updateStatus() {
            progressText.textContent = 'Emparejadas: ' + matchedCount + ' / ' + totalPairs;
            mistakesText.textContent = 'Errores: ' + mistakes;
        }

        function setSelected(entry, isSelected) {
            if (!entry) {
                return;
            }
            if (isSelected) {
                entry.button.classList.add('is-selected');
                entry.button.setAttribute('aria-pressed', 'true');
            } else {
                entry.button.classList.remove('is-selected');
                entry.button.setAttribute('aria-pressed', 'false');
            }
        }

        function finishIfComplete() {
            if (completed || matchedCount < totalPairs) {
                return;
            }
            completed = true;
            var isCorrect = mistakes <= 1;

            feedback.hidden = false;
            feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');
            if (mistakes === 0) {
                feedback.textContent = '¡Perfecto! Emparejaste todas las palabras sin errores.';
            } else if (mistakes === 1) {
                feedback.textContent = '¡Muy bien! Completaste todas las parejas con solo 1 error.';
            } else {
                feedback.textContent = 'Completaste las ' + totalPairs + ' parejas con ' + mistakes + ' errores. Repasa este vocabulario para mejorar.';
            }

            onResult({
                isCorrect: isCorrect,
                detail: {
                    mistakes: mistakes,
                    totalPairs: totalPairs
                }
            });
        }

        function evaluateSelection() {
            if (!selectedEn || !selectedEs) {
                return;
            }

            var enChoice = selectedEn;
            var esChoice = selectedEs;

            if (enChoice.pairId === esChoice.pairId) {
                setSelected(enChoice, false);
                setSelected(esChoice, false);

                enChoice.matched = true;
                esChoice.matched = true;
                enChoice.button.classList.add('is-matched');
                esChoice.button.classList.add('is-matched');
                enChoice.button.disabled = true;
                esChoice.button.disabled = true;

                selectedEn = null;
                selectedEs = null;
                matchedCount += 1;
                updateStatus();
                finishIfComplete();
                return;
            }

            mistakes += 1;
            updateStatus();
            busy = true;

            setSelected(enChoice, false);
            setSelected(esChoice, false);
            enChoice.button.classList.add('is-wrong');
            esChoice.button.classList.add('is-wrong');

            window.setTimeout(function () {
                enChoice.button.classList.remove('is-wrong');
                esChoice.button.classList.remove('is-wrong');
                selectedEn = null;
                selectedEs = null;
                busy = false;
            }, 480);
        }

        function createColumnButtons(items, side, colEl) {
            items.forEach(function (item) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'fp-matching-item';
                btn.textContent = item.text;
                btn.setAttribute('aria-pressed', 'false');

                var entry = {
                    pairId: item.pairId,
                    button: btn,
                    matched: false
                };

                btn.addEventListener('click', function () {
                    if (completed || busy || entry.matched) {
                        return;
                    }

                    if (side === 'en') {
                        if (selectedEn === entry) {
                            setSelected(selectedEn, false);
                            selectedEn = null;
                            return;
                        }
                        if (selectedEn) {
                            setSelected(selectedEn, false);
                        }
                        selectedEn = entry;
                        setSelected(selectedEn, true);
                    } else {
                        if (selectedEs === entry) {
                            setSelected(selectedEs, false);
                            selectedEs = null;
                            return;
                        }
                        if (selectedEs) {
                            setSelected(selectedEs, false);
                        }
                        selectedEs = entry;
                        setSelected(selectedEs, true);
                    }

                    evaluateSelection();
                });

                colEl.appendChild(btn);
            });
        }

        createColumnButtons(enItems, 'en', enCol);
        createColumnButtons(esItems, 'es', esCol);
        updateStatus();

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        wrapper.appendChild(statusBar);
        wrapper.appendChild(grid);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
