(function () {
    'use strict';

    var engine = window.FluentPaceEngine;
    if (!engine || !engine.hooks || !engine.completionExtras) {
        return;
    }

    var results = [];
    var indexByKey = {};

    function resetState() {
        results = [];
        indexByKey = {};
    }

    engine.hooks.on('lessonStarted', function () {
        resetState();
    });

    engine.hooks.on('exerciseResult', function (data) {
        if (!data || typeof data !== 'object') {
            return;
        }

        var mode = (data.payload && typeof data.payload.mode === 'string' && data.payload.mode !== '')
            ? data.payload.mode
            : 'lesson';
        if (mode !== 'lesson') {
            return;
        }

        var key = typeof data.key === 'string' ? data.key.trim() : '';
        if (key === '') {
            return;
        }

        var type = typeof data.type === 'string' ? data.type.trim() : '';
        var entry = {
            key: key,
            type: type,
            correct: !!data.isCorrect
        };

        if (Object.prototype.hasOwnProperty.call(indexByKey, key)) {
            results[indexByKey[key]] = entry;
            return;
        }

        indexByKey[key] = results.length;
        results.push(entry);
    });

    engine.completionExtras.register('exercise_results', function () {
        return results.slice();
    });
})();
