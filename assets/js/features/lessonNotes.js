(function () {
    'use strict';

    var DEBOUNCE_MS = 400;
    var KEY_PREFIX = 'fp_lesson_note_';

    function formatTime(date) {
        var hours = String(date.getHours()).padStart(2, '0');
        var minutes = String(date.getMinutes()).padStart(2, '0');
        return hours + ':' + minutes;
    }

    function readStorage(key) {
        try {
            return { ok: true, value: window.localStorage.getItem(key) };
        } catch (err) {
            return { ok: false, value: null };
        }
    }

    function writeStorage(key, value) {
        try {
            if (value === '') {
                window.localStorage.removeItem(key);
            } else {
                window.localStorage.setItem(key, value);
            }
            return true;
        } catch (err) {
            return false;
        }
    }

    function removeStorage(key) {
        try {
            window.localStorage.removeItem(key);
            return true;
        } catch (err) {
            return false;
        }
    }

    function initNoteWidget(textarea) {
        var slug = (textarea.getAttribute('data-lesson-slug') || '').trim();
        if (slug === '') {
            return;
        }

        var storageKey = KEY_PREFIX + slug;
        var container = textarea.closest('.fp-notes-widget') || textarea.parentElement || document;
        var statusEl = container.querySelector('[data-lesson-notes-status]');
        var clearBtn = container.querySelector('[data-lesson-notes-clear]');
        var debounceTimer = null;

        function setStatus(text) {
            if (statusEl) {
                statusEl.textContent = text;
            }
        }

        var initial = readStorage(storageKey);
        if (!initial.ok) {
            setStatus('Almacenamiento local no disponible');
            return;
        }

        if (typeof initial.value === 'string' && initial.value !== '') {
            textarea.value = initial.value;
            setStatus('Guardado localmente');
        } else {
            setStatus('Guardado localmente (sin notas aún)');
        }

        function persistNow() {
            if (debounceTimer !== null) {
                window.clearTimeout(debounceTimer);
                debounceTimer = null;
            }

            var value = textarea.value;
            var saved = writeStorage(storageKey, value);
            if (!saved) {
                setStatus('No se pudo guardar en este navegador');
                return;
            }

            if (value === '') {
                setStatus('Nota vacía · sin guardar');
            } else {
                setStatus('Guardado localmente · ' + formatTime(new Date()));
            }
        }

        textarea.addEventListener('input', function () {
            setStatus('Guardando...');
            if (debounceTimer !== null) {
                window.clearTimeout(debounceTimer);
            }
            debounceTimer = window.setTimeout(persistNow, DEBOUNCE_MS);
        });

        textarea.addEventListener('blur', function () {
            if (debounceTimer !== null) {
                persistNow();
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (debounceTimer !== null) {
                    window.clearTimeout(debounceTimer);
                    debounceTimer = null;
                }

                textarea.value = '';
                var removed = removeStorage(storageKey);
                if (removed) {
                    setStatus('Nota eliminada');
                } else {
                    setStatus('No se pudo limpiar el almacenamiento local');
                }
                textarea.focus();
            });
        }
    }

    function initAll() {
        var textareas = document.querySelectorAll('[data-lesson-notes]');
        for (var i = 0; i < textareas.length; i++) {
            initNoteWidget(textareas[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
