(function () {
    'use strict';

    var engine = window.FluentPaceEngine;
    if (!engine || !engine.hooks || !engine.completionExtras) {
        return;
    }

    var lessonMistakes = [];
    var lessonMistakeKeys = {};
    var reviewResults = [];

    function resetState() {
        lessonMistakes = [];
        lessonMistakeKeys = {};
        reviewResults = [];
    }

    engine.hooks.on('lessonStarted', function () {
        resetState();
    });

    engine.hooks.on('exerciseResult', function (data) {
        if (!data || typeof data !== 'object') {
            return;
        }

        var key = typeof data.key === 'string' ? data.key.trim() : '';
        if (key === '') {
            return;
        }

        var type = typeof data.type === 'string' && data.type.trim() !== ''
            ? data.type.trim()
            : 'unknown';
        var mode = (data.payload && typeof data.payload.mode === 'string' && data.payload.mode !== '')
            ? data.payload.mode
            : 'lesson';

        if (mode === 'review') {
            var lessonId = 0;
            if (data.exercise && data.exercise._lesson_id !== undefined) {
                lessonId = Number(data.exercise._lesson_id) || 0;
            }

            var updated = false;
            for (var i = 0; i < reviewResults.length; i += 1) {
                if (reviewResults[i].key === key && reviewResults[i].lesson_id === lessonId) {
                    reviewResults[i].is_correct = !!data.isCorrect;
                    reviewResults[i].type = type;
                    updated = true;
                    break;
                }
            }
            if (!updated) {
                reviewResults.push({
                    key: key,
                    lesson_id: lessonId,
                    type: type,
                    is_correct: !!data.isCorrect
                });
            }
            return;
        }

        if (!data.isCorrect && !lessonMistakeKeys[key]) {
            lessonMistakeKeys[key] = true;
            lessonMistakes.push({
                key: key,
                type: type
            });
        }
    });

    engine.completionExtras.register('mistakes', function (context) {
        var mode = (context && typeof context.mode === 'string' && context.mode !== '')
            ? context.mode
            : 'lesson';

        if (mode === 'review') {
            return reviewResults.slice();
        }

        return lessonMistakes.slice();
    });

    engine.hooks.on('lessonFinished', function (data) {
        if (!data || !data.payload || data.payload.mode !== 'review') {
            return;
        }
        if (!data.response || !data.response.ok) {
            return;
        }

        var summaryBadge = document.querySelector('[data-summary-badge]');
        if (summaryBadge) {
            summaryBadge.textContent = '¡Repaso completado!';
        }

        var summaryStatus = document.querySelector('[data-summary-status]');
        if (summaryStatus) {
            var resolved = typeof data.response.resolved_count === 'number'
                ? data.response.resolved_count
                : 0;
            var remaining = typeof data.response.remaining_mistakes === 'number'
                ? data.response.remaining_mistakes
                : 0;

            var parts = [];
            parts.push('Ejercicios dominados en esta sesión: ' + resolved + '.');
            if (remaining > 0) {
                parts.push('Aún tienes ' + remaining + ' ejercicio(s) pendiente(s) por repasar.');
            } else {
                parts.push('¡Excelente! No tienes errores pendientes por repasar.');
            }
            if (data.response.streak && typeof data.response.streak.current_streak === 'number') {
                parts.push('Racha actual: ' + data.response.streak.current_streak + ' día(s).');
            }

            summaryStatus.textContent = parts.join(' ');
        }
    });
})();
