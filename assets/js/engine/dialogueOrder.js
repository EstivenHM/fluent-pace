(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function shuffleLines(lines) {
        var list = lines.map(function (line, index) {
            return {
                id: index,
                speaker: String(line && line.speaker ? line.speaker : '').trim(),
                text: String(line && line.text ? line.text : '').trim()
            };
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

    function normalizeLine(text) {
        return String(text || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    function getSpeechHelper() {
        if (
            window.FluentPace
            && window.FluentPace.speech
            && typeof window.FluentPace.speech.speak === 'function'
            && (typeof window.FluentPace.speech.isSupported !== 'function' || window.FluentPace.speech.isSupported())
        ) {
            return window.FluentPace.speech;
        }
        return null;
    }

    window.FluentPaceEngine.dialogue_order = function (container, exercise, onResult) {
        var sourceLines = Array.isArray(exercise.lines)
            ? exercise.lines.map(function (line, index) {
                return {
                    id: index,
                    speaker: String(line && line.speaker ? line.speaker : '').trim(),
                    text: String(line && line.text ? line.text : '').trim()
                };
            })
            : [];

        var speechHelper = getSpeechHelper();
        var poolItems = shuffleLines(sourceLines);
        var selectedItems = [];
        var locked = false;
        var reported = false;

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-dialogue-order';

        var badge = document.createElement('span');
        badge.className = 'fp-badge';
        badge.textContent = 'Ordenar diálogo';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = 'Ordena las líneas para reconstruir la conversación:';

        var orderedLabel = document.createElement('p');
        orderedLabel.className = 'fp-dialogue-section-label';
        orderedLabel.textContent = 'Conversación ordenada';

        var orderedArea = document.createElement('div');
        orderedArea.className = 'fp-dialogue-tray';
        orderedArea.setAttribute('aria-label', 'Conversación ordenada');

        var poolLabel = document.createElement('p');
        poolLabel.className = 'fp-dialogue-section-label';
        poolLabel.textContent = 'Líneas disponibles';

        var poolArea = document.createElement('div');
        poolArea.className = 'fp-dialogue-pool';
        poolArea.setAttribute('aria-label', 'Líneas disponibles');

        var actions = document.createElement('div');
        actions.className = 'fp-actions';

        var checkBtn = document.createElement('button');
        checkBtn.type = 'button';
        checkBtn.className = 'fp-btn fp-btn-primary';
        checkBtn.textContent = 'Comprobar orden';
        checkBtn.disabled = true;

        var clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'fp-btn fp-btn-secondary';
        clearBtn.textContent = 'Limpiar';
        clearBtn.disabled = true;

        actions.appendChild(checkBtn);
        actions.appendChild(clearBtn);

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box';
        feedback.hidden = true;

        function isPositionCorrect(item, index) {
            var expected = sourceLines[index];
            if (!expected || !item) {
                return false;
            }
            return (
                normalizeLine(item.speaker) === normalizeLine(expected.speaker)
                && normalizeLine(item.text) === normalizeLine(expected.text)
            );
        }

        function createLineRow(item, options) {
            var row = document.createElement('div');
            var rowClass = 'fp-dialogue-row';
            if (options.inTray) {
                rowClass += ' is-ordered';
            }
            if (options.isUsed) {
                rowClass += ' is-used';
            }
            if (options.stateClass) {
                rowClass += ' ' + options.stateClass;
            }
            row.className = rowClass;

            var lineBtn = document.createElement('button');
            lineBtn.type = 'button';
            lineBtn.className = 'fp-dialogue-line-btn';
            lineBtn.disabled = Boolean(options.disabled);

            if (typeof options.orderIndex === 'number') {
                var stepBadge = document.createElement('span');
                stepBadge.className = 'fp-dialogue-step';
                stepBadge.textContent = String(options.orderIndex + 1);
                lineBtn.appendChild(stepBadge);
            }

            var content = document.createElement('span');
            content.className = 'fp-dialogue-content';

            var speakerEl = document.createElement('span');
            speakerEl.className = 'fp-dialogue-speaker';
            speakerEl.textContent = item.speaker;

            var textEl = document.createElement('span');
            textEl.className = 'fp-dialogue-text';
            textEl.textContent = item.text;

            content.appendChild(speakerEl);
            content.appendChild(textEl);
            lineBtn.appendChild(content);

            lineBtn.addEventListener('click', function () {
                if (options.disabled) {
                    return;
                }
                options.onSelect();
            });

            row.appendChild(lineBtn);

            if (speechHelper) {
                var ttsBtn = document.createElement('button');
                ttsBtn.type = 'button';
                ttsBtn.className = 'fp-dialogue-tts-btn';
                ttsBtn.textContent = '\uD83D\uDD0A';
                ttsBtn.title = 'Escuchar línea';
                ttsBtn.setAttribute('aria-label', 'Escuchar línea de ' + item.speaker);
                ttsBtn.addEventListener('click', function (event) {
                    event.stopPropagation();
                    speechHelper.speak(item.text, { rate: 1.0 });
                });
                row.appendChild(ttsBtn);
            }

            return row;
        }

        function render() {
            orderedArea.textContent = '';
            poolArea.textContent = '';

            if (selectedItems.length === 0) {
                var placeholder = document.createElement('span');
                placeholder.className = 'fp-help-text fp-dialogue-placeholder';
                placeholder.textContent = 'Toca las líneas de abajo en el orden correcto...';
                orderedArea.appendChild(placeholder);
            } else {
                selectedItems.forEach(function (item, pos) {
                    var stateClass = '';
                    if (locked) {
                        stateClass = isPositionCorrect(item, pos) ? 'is-correct' : 'is-wrong';
                    }
                    var row = createLineRow(item, {
                        inTray: true,
                        orderIndex: pos,
                        disabled: locked,
                        stateClass: stateClass,
                        onSelect: function () {
                            if (locked) {
                                return;
                            }
                            selectedItems.splice(pos, 1);
                            render();
                        }
                    });
                    orderedArea.appendChild(row);
                });
            }

            poolItems.forEach(function (item) {
                var isUsed = selectedItems.some(function (sel) {
                    return sel.id === item.id;
                });
                var row = createLineRow(item, {
                    inTray: false,
                    isUsed: isUsed,
                    disabled: locked || isUsed,
                    onSelect: function () {
                        if (locked || isUsed) {
                            return;
                        }
                        selectedItems.push(item);
                        render();
                    }
                });
                poolArea.appendChild(row);
            });

            checkBtn.disabled = locked || sourceLines.length === 0 || selectedItems.length !== sourceLines.length;
            clearBtn.disabled = locked || selectedItems.length === 0;
        }

        clearBtn.addEventListener('click', function () {
            if (locked) {
                return;
            }
            selectedItems = [];
            render();
        });

        checkBtn.addEventListener('click', function () {
            if (locked || reported || selectedItems.length !== sourceLines.length || sourceLines.length === 0) {
                return;
            }

            locked = true;
            reported = true;
            render();

            var isCorrect = sourceLines.every(function (_expected, index) {
                return isPositionCorrect(selectedItems[index], index);
            });

            feedback.hidden = false;
            feedback.textContent = '';
            feedback.className = 'fp-feedback-box ' + (isCorrect ? 'is-correct' : 'is-wrong');

            if (isCorrect) {
                feedback.textContent = '¡Muy bien! Ordenaste el diálogo correctamente.';
            } else {
                var title = document.createElement('p');
                title.className = 'fp-dialogue-feedback-title';
                title.textContent = 'Orden correcto del diálogo:';
                feedback.appendChild(title);

                var solutionList = document.createElement('ol');
                solutionList.className = 'fp-dialogue-solution-list';

                sourceLines.forEach(function (line) {
                    var li = document.createElement('li');
                    var speakerStrong = document.createElement('strong');
                    speakerStrong.textContent = line.speaker + ': ';
                    li.appendChild(speakerStrong);
                    li.appendChild(document.createTextNode(line.text));
                    solutionList.appendChild(li);
                });

                feedback.appendChild(solutionList);
            }

            onResult({ isCorrect: isCorrect });
        });

        render();

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        wrapper.appendChild(orderedLabel);
        wrapper.appendChild(orderedArea);
        wrapper.appendChild(poolLabel);
        wrapper.appendChild(poolArea);
        wrapper.appendChild(actions);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
