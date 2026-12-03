(function () {
    'use strict';

    var engine = window.FluentPaceEngine;
    if (!engine || !engine.hooks || typeof engine.hooks.on !== 'function') {
        return;
    }

    function hasStudentAi() {
        return !!(
            window.FluentPace
            && window.FluentPace.ai
            && typeof window.FluentPace.ai.hasStudentKey === 'function'
            && typeof window.FluentPace.ai.generate === 'function'
            && window.FluentPace.ai.hasStudentKey()
        );
    }

    function getSlotElements() {
        var slot = document.querySelector('[data-ai-explain-slot]');
        if (!slot) {
            return null;
        }
        var body = slot.querySelector('[data-ai-explain-body]') || slot;
        var closeBtn = slot.querySelector('[data-ai-explain-close]');
        return {
            slot: slot,
            body: body,
            closeBtn: closeBtn
        };
    }

    function hideSlot() {
        var els = getSlotElements();
        if (!els) {
            return;
        }
        els.slot.hidden = true;
        els.body.textContent = '';
    }

    function wireCloseButton() {
        var els = getSlotElements();
        if (!els || !els.closeBtn || els.closeBtn.getAttribute('data-ai-explain-bound') === '1') {
            return;
        }
        els.closeBtn.setAttribute('data-ai-explain-bound', '1');
        els.closeBtn.addEventListener('click', function () {
            els.slot.hidden = true;
        });
    }

    function stringifyValue(val) {
        if (val === null || val === undefined) {
            return '';
        }
        if (typeof val === 'string' || typeof val === 'number' || typeof val === 'boolean') {
            return String(val).trim();
        }
        if (Array.isArray(val)) {
            return val
                .map(function (item) {
                    if (item && typeof item === 'object') {
                        var parts = [];
                        if (item.en) {
                            parts.push(String(item.en));
                        }
                        if (item.es) {
                            parts.push(String(item.es));
                        }
                        if (item.left && item.right) {
                            parts.push(String(item.left) + ' = ' + String(item.right));
                        }
                        return parts.length > 0 ? parts.join(' - ') : JSON.stringify(item);
                    }
                    return String(item);
                })
                .filter(function (s) { return s !== ''; })
                .join(' | ');
        }
        return '';
    }

    function buildExerciseSummary(data) {
        var ex = (data && data.exercise && typeof data.exercise === 'object') ? data.exercise : {};
        var payload = (data && data.payload && typeof data.payload === 'object') ? data.payload : {};
        var lines = [];

        if (payload.title) {
            lines.push('Lección: ' + String(payload.title).trim());
        }
        if (payload.cefr_level) {
            lines.push('Nivel CEFR: ' + String(payload.cefr_level).trim());
        }
        if (data && data.type) {
            lines.push('Tipo de ejercicio: ' + String(data.type).trim());
        }

        var fields = [
            ['Consigna', ex.prompt || ex.question || ex.instruction],
            ['Oración', ex.sentence || ex.phrase || ex.source || ex.text],
            ['Opciones', ex.options || ex.choices || ex.words],
            ['Respuesta correcta', ex.correct_answer || ex.answer || ex.target || ex.correct],
            ['Explicación original', ex.explanation || ex.hint || ex.feedback]
        ];

        for (var i = 0; i < fields.length; i += 1) {
            var formatted = stringifyValue(fields[i][1]);
            if (formatted !== '') {
                lines.push(fields[i][0] + ': ' + formatted);
            }
        }

        if (data && data.detail && typeof data.detail === 'object') {
            var userAns = stringifyValue(data.detail.userAnswer || data.detail.selected || data.detail.input);
            if (userAns !== '') {
                lines.push('Respuesta del estudiante: ' + userAns);
            }
        }

        return lines.join('\n');
    }

    function buildPrompt(data) {
        var summary = buildExerciseSummary(data);
        return [
            'Un estudiante de inglés falló el siguiente ejercicio:',
            '',
            summary,
            '',
            'Explícale el concepto de otra forma, muy sencilla, clara y amable en español (sin tecnicismos innecesarios, en 1 o 2 párrafos breves).',
            'Después incluye exactamente 2 ejemplos cortos y cotidianos en inglés con su traducción al español.',
            'Responde en texto plano sin usar formato Markdown (sin asteriscos, almohadillas ni bloques de código).'
        ].join('\n');
    }

    function renderMessage(target, text, isError) {
        target.textContent = '';

        var paragraphs = String(text || '')
            .replace(/\r\n/g, '\n')
            .split(/\n{2,}/);

        var rendered = 0;
        for (var i = 0; i < paragraphs.length; i += 1) {
            var block = paragraphs[i].trim();
            if (block === '') {
                continue;
            }
            var lines = block.split('\n');
            for (var j = 0; j < lines.length; j += 1) {
                var line = lines[j].trim();
                if (line === '') {
                    continue;
                }
                var p = document.createElement('p');
                p.style.margin = '0';
                p.style.lineHeight = '1.55';
                p.style.color = isError ? 'var(--fp-danger)' : 'var(--fp-text)';
                p.textContent = line;
                target.appendChild(p);
                rendered += 1;
            }
        }

        if (rendered === 0) {
            var fallback = document.createElement('p');
            fallback.style.margin = '0';
            fallback.style.color = 'var(--fp-text-muted)';
            fallback.textContent = 'No se recibió contenido de la IA. Inténtalo de nuevo.';
            target.appendChild(fallback);
        }
    }

    function ensureFallbackContainer(stage) {
        var existing = stage.querySelector('[data-ai-explain-inline]');
        if (existing) {
            return existing;
        }
        var box = document.createElement('div');
        box.setAttribute('data-ai-explain-inline', '1');
        box.className = 'fp-stack';
        box.style.marginTop = '0.75rem';
        box.style.padding = '0.9rem 1rem';
        box.style.borderRadius = 'var(--fp-radius)';
        box.style.backgroundColor = 'var(--fp-surface-muted)';
        box.style.border = '1px solid var(--fp-border)';
        box.style.gap = '0.5rem';
        stage.appendChild(box);
        return box;
    }

    engine.hooks.on('lessonStarted', function () {
        hideSlot();
    });

    engine.hooks.on('exerciseRendered', function () {
        hideSlot();
    });

    engine.hooks.on('exerciseResult', function (data) {
        if (!data || typeof data !== 'object' || data.isCorrect) {
            return;
        }
        if (!hasStudentAi()) {
            return;
        }

        var stage = document.querySelector('[data-exercise-stage]');
        if (!stage || stage.querySelector('[data-ai-explain-trigger]')) {
            return;
        }

        wireCloseButton();

        var wrap = document.createElement('div');
        wrap.setAttribute('data-ai-explain-wrap', '1');
        wrap.style.marginTop = '0.75rem';
        wrap.style.display = 'flex';
        wrap.style.alignItems = 'center';
        wrap.style.gap = '0.5rem';
        wrap.style.flexWrap = 'wrap';

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'fp-btn fp-btn-secondary fp-btn-sm';
        btn.setAttribute('data-ai-explain-trigger', '1');
        btn.textContent = 'Explícamelo de otra forma (IA)';

        var busy = false;
        btn.addEventListener('click', async function () {
            if (busy) {
                return;
            }
            busy = true;
            btn.disabled = true;
            var originalLabel = btn.textContent;
            btn.textContent = 'Generando explicación...';

            var slotEls = getSlotElements();
            var targetBody = slotEls ? slotEls.body : ensureFallbackContainer(stage);

            if (slotEls) {
                slotEls.slot.hidden = false;
            }

            targetBody.textContent = '';
            var loadingText = document.createElement('p');
            loadingText.className = 'fp-help-text';
            loadingText.style.margin = '0';
            loadingText.textContent = 'Pensando una explicación más sencilla...';
            targetBody.appendChild(loadingText);

            if (slotEls && typeof slotEls.slot.scrollIntoView === 'function') {
                slotEls.slot.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            try {
                var reply = await window.FluentPace.ai.generate(buildPrompt(data), {
                    json: false,
                    temperature: 0.5,
                    system: 'Eres un tutor amable de inglés para hispanohablantes. Das explicaciones claras, breves y prácticas en texto plano sin Markdown.'
                });
                renderMessage(targetBody, reply, false);
                btn.textContent = 'Pedir otra explicación (IA)';
            } catch (err) {
                var errMsg = (err && err.message)
                    ? err.message
                    : 'No se pudo obtener la explicación de la IA. Revisa tu clave en Perfil.';
                renderMessage(targetBody, errMsg, true);
                btn.textContent = originalLabel;
            } finally {
                busy = false;
                btn.disabled = false;
            }
        });

        wrap.appendChild(btn);

        var nextWrap = stage.querySelector(':scope > .fp-actions');
        if (nextWrap) {
            stage.insertBefore(wrap, nextWrap);
        } else {
            stage.appendChild(wrap);
        }
    });
})();
