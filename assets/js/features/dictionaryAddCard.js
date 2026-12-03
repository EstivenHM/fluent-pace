(function () {
    'use strict';

    function extractCurrentEntry(bodyEl) {
        if (!bodyEl) {
            return null;
        }

        var wordEl = bodyEl.querySelector('.fp-dict-word');
        if (!wordEl) {
            return null;
        }

        var word = String(wordEl.textContent || '').trim().slice(0, 100);
        if (word === '') {
            return null;
        }

        var defEl = bodyEl.querySelector('.fp-dict-defs li p:not(.fp-help-text)');
        var hint = defEl ? String(defEl.textContent || '').trim() : '';
        if (hint === '') {
            var ipaEl = bodyEl.querySelector('.fp-dict-ipa');
            hint = ipaEl ? String(ipaEl.textContent || '').trim() : '';
        }

        return {
            word: word,
            translation_hint: hint.slice(0, 255)
        };
    }

    function initDictionaryAddCard() {
        var drawer = document.querySelector('[data-dictionary-drawer]');
        if (!drawer) {
            return;
        }

        var body = drawer.querySelector('[data-dictionary-body]');
        var wrap = drawer.querySelector('[data-dict-add-card-wrap]');
        var addBtn = drawer.querySelector('[data-dict-add-card]');
        var statusEl = drawer.querySelector('[data-dict-add-card-status]');

        if (!body || !addBtn) {
            return;
        }

        var isSubmitting = false;

        function setStatus(message, tone) {
            if (!statusEl) {
                return;
            }
            statusEl.textContent = message;
            if (tone === 'success') {
                statusEl.style.color = 'var(--fp-success)';
            } else if (tone === 'error') {
                statusEl.style.color = 'var(--fp-danger)';
            } else {
                statusEl.style.color = '';
            }
        }

        function syncVisibility() {
            var entry = extractCurrentEntry(body);
            isSubmitting = false;

            if (entry) {
                if (wrap) {
                    wrap.hidden = false;
                }
                addBtn.disabled = false;
                addBtn.textContent = '+ Añadir al mazo';
                setStatus('', '');
            } else {
                if (wrap) {
                    wrap.hidden = true;
                }
                setStatus('', '');
            }
        }

        if (typeof MutationObserver === 'function') {
            var observer = new MutationObserver(syncVisibility);
            observer.observe(body, { childList: true });
        }

        syncVisibility();

        addBtn.addEventListener('click', async function () {
            if (isSubmitting) {
                return;
            }

            var entry = extractCurrentEntry(body);
            if (!entry) {
                setStatus('Busca una palabra primero para añadirla a tu mazo.', 'error');
                return;
            }

            var syncUrl = addBtn.getAttribute('data-sync-url') || '';
            if (syncUrl === '' || !window.FluentPace || typeof window.FluentPace.apiPost !== 'function') {
                setStatus('No se pudo conectar con el servicio de flashcards.', 'error');
                return;
            }

            isSubmitting = true;
            addBtn.disabled = true;
            addBtn.textContent = 'Guardando...';
            setStatus('', '');

            try {
                var result = await window.FluentPace.apiPost(syncUrl, {
                    items: [
                        {
                            word: entry.word,
                            translation_hint: entry.translation_hint,
                            status: 'review_later'
                        }
                    ]
                });

                if (!result || !result.ok) {
                    throw new Error((result && result.error) ? result.error : 'No se pudo guardar la palabra en tu mazo.');
                }

                addBtn.textContent = 'Guardada en tu mazo';
                setStatus('Guardada en tu mazo', 'success');
            } catch (err) {
                addBtn.disabled = false;
                addBtn.textContent = '+ Añadir al mazo';
                setStatus((err && err.message) ? err.message : 'No se pudo guardar la palabra en tu mazo.', 'error');
            } finally {
                isSubmitting = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initDictionaryAddCard);
})();
