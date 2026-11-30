(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function shuffleTokens(tokens) {
        var list = tokens.map(function (text, index) {
            return { id: index, text: String(text) };
        });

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
            return item.id === idx;
        });
        if (sameOrder) {
            var first = list[0];
            list[0] = list[1];
            list[1] = first;
        }

        return list;
    }

    function normalizeSentence(text) {
        return String(text || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    window.FluentPaceEngine.sentence_builder = function (container, exercise, onResult) {
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Ordenar oración';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = 'Ordena los bloques para expresar: "' + (exercise.translation || '') + '"';

        var tray = document.createElement('div');
        tray.className = 'fp-sentence-tray';
        tray.setAttribute('aria-label', 'Oración armada');

        var bank = document.createElement('div');
        bank.className = 'fp-token-bank';
        bank.setAttribute('aria-label', 'Bloques disponibles');

        var actions = document.createElement('div');
        actions.className = 'fp-actions';

        var checkBtn = document.createElement('button');
        checkBtn.type = 'button';
        checkBtn.className = 'fp-btn fp-btn-primary';
        checkBtn.textContent = 'Comprobar';
        checkBtn.disabled = true;

        var clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'fp-btn fp-btn-secondary';
        clearBtn.textContent = 'Limpiar';

        actions.appendChild(checkBtn);
        actions.appendChild(clearBtn);

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        var sourceTokens = Array.isArray(exercise.tokens) ? exercise.tokens : [];
        var bankItems = shuffleTokens(sourceTokens);
        var selectedItems = [];
        var locked = false;

        function renderTokens() {
            tray.textContent = '';
            bank.textContent = '';

            if (selectedItems.length === 0) {
                var placeholder = document.createElement('span');
                placeholder.className = 'fp-help-text';
                placeholder.style.margin = '0';
                placeholder.textContent = 'Toca las palabras de abajo en orden...';
                tray.appendChild(placeholder);
            } else {
                selectedItems.forEach(function (item, pos) {
                    var chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'fp-token-chip';
                    chip.textContent = item.text;
                    chip.disabled = locked;
                    chip.addEventListener('click', function () {
                        if (locked) {
                            return;
                        }
                        selectedItems.splice(pos, 1);
                        renderTokens();
                    });
                    tray.appendChild(chip);
                });
            }

            bankItems.forEach(function (item) {
                var isUsed = selectedItems.some(function (sel) {
                    return sel.id === item.id;
                });
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'fp-token-chip' + (isUsed ? ' is-used' : '');
                chip.textContent = item.text;
                chip.disabled = locked || isUsed;
                chip.addEventListener('click', function () {
                    if (locked || isUsed) {
                        return;
                    }
                    selectedItems.push(item);
                    renderTokens();
                });
                bank.appendChild(chip);
            });

            checkBtn.disabled = locked || selectedItems.length === 0;
            clearBtn.disabled = locked || selectedItems.length === 0;
        }

        clearBtn.addEventListener('click', function () {
            if (locked) {
                return;
            }
            selectedItems = [];
            renderTokens();
        });

        checkBtn.addEventListener('click', function () {
            if (locked || selectedItems.length === 0) {
                return;
            }
            locked = true;
            renderTokens();

            var built = selectedItems.map(function (item) {
                return item.text;
            }).join(' ');
            var expected = sourceTokens.join(' ');
            var isCorrect = normalizeSentence(built) === normalizeSentence(expected);

            feedback.hidden = false;
            feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');
            feedback.textContent = isCorrect
                ? '¡Muy bien! Oración armada correctamente.'
                : 'Orden correcto: ' + expected;

            onResult({ isCorrect: isCorrect });
        });

        renderTokens();

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        wrapper.appendChild(tray);
        wrapper.appendChild(bank);
        wrapper.appendChild(actions);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
