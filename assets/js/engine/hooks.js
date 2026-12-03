(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    var listeners = {};
    var collectors = {};

    window.FluentPaceEngine.hooks = {
        on: function (event, fn) {
            if (typeof event !== 'string' || event === '' || typeof fn !== 'function') {
                return;
            }
            if (!listeners[event]) {
                listeners[event] = [];
            }
            if (listeners[event].indexOf(fn) === -1) {
                listeners[event].push(fn);
            }
        },

        off: function (event, fn) {
            if (typeof event !== 'string' || !listeners[event]) {
                return;
            }
            var idx = listeners[event].indexOf(fn);
            if (idx !== -1) {
                listeners[event].splice(idx, 1);
            }
        },

        emit: function (event, data) {
            if (typeof event !== 'string' || !listeners[event] || listeners[event].length === 0) {
                return;
            }
            var snapshot = listeners[event].slice();
            for (var i = 0; i < snapshot.length; i += 1) {
                try {
                    snapshot[i](data);
                } catch (err) {
                    if (window.console && typeof window.console.error === 'function') {
                        window.console.error('[FluentPaceEngine.hooks:' + event + ']', err);
                    }
                }
            }
        }
    };

    window.FluentPaceEngine.completionExtras = {
        register: function (key, collectorFn) {
            if (typeof key !== 'string' || key === '' || typeof collectorFn !== 'function') {
                return;
            }
            collectors[key] = collectorFn;
        },

        collect: function (context) {
            var result = {};
            var keys = Object.keys(collectors);
            for (var i = 0; i < keys.length; i += 1) {
                var key = keys[i];
                try {
                    var value = collectors[key](context || {});
                    if (value !== undefined) {
                        result[key] = value;
                    }
                } catch (err) {
                    if (window.console && typeof window.console.error === 'function') {
                        window.console.error('[FluentPaceEngine.completionExtras:' + key + ']', err);
                    }
                }
            }
            return result;
        },

        reset: function () {
            collectors = {};
        }
    };
})();
