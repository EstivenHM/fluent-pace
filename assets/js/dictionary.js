(function () {
    'use strict';

    var CACHE_PREFIX = 'fp_dict_v1_';
    var CACHE_TTL_MS = 7 * 24 * 60 * 60 * 1000;

    function normalizeWord(raw) {
        return String(raw || '')
            .trim()
            .toLowerCase()
            .replace(/^[^a-z]+|[^a-z-]+$/g, '');
    }

    function readCache(word) {
        try {
            var raw = localStorage.getItem(CACHE_PREFIX + word);
            if (!raw) {
                return null;
            }
            var parsed = JSON.parse(raw);
            if (!parsed || typeof parsed.ts !== 'number' || (Date.now() - parsed.ts) > CACHE_TTL_MS) {
                localStorage.removeItem(CACHE_PREFIX + word);
                return null;
            }
            return parsed.data;
        } catch (err) {
            return null;
        }
    }

    function writeCache(word, data) {
        try {
            localStorage.setItem(CACHE_PREFIX + word, JSON.stringify({
                ts: Date.now(),
                data: data
            }));
        } catch (err) {
            // Ignore quota errors in private browsing modes
        }
    }

    function speakFallback(word) {
        if (window.FluentPace && window.FluentPace.speech && window.FluentPace.speech.isSupported()) {
            window.FluentPace.speech.speak(word, { rate: 0.95 });
            return;
        }
        if (!window.speechSynthesis || typeof SpeechSynthesisUtterance === 'undefined') {
            return;
        }
        window.speechSynthesis.cancel();
        var u = new SpeechSynthesisUtterance(word);
        u.lang = 'en-US';
        window.speechSynthesis.speak(u);
    }

    function findAudioUrl(entry) {
        var phonetics = Array.isArray(entry.phonetics) ? entry.phonetics : [];
        for (var i = 0; i < phonetics.length; i++) {
            if (phonetics[i] && typeof phonetics[i].audio === 'string' && phonetics[i].audio !== '') {
                return phonetics[i].audio;
            }
        }
        return '';
    }

    function findPhoneticText(entry) {
        if (entry.phonetic) {
            return String(entry.phonetic);
        }
        var phonetics = Array.isArray(entry.phonetics) ? entry.phonetics : [];
        for (var i = 0; i < phonetics.length; i++) {
            if (phonetics[i] && phonetics[i].text) {
                return String(phonetics[i].text);
            }
        }
        return '';
    }

    function renderEntries(bodyEl, entries, queriedWord) {
        bodyEl.textContent = '';

        var first = entries[0] || {};
        var header = document.createElement('div');
        header.className = 'fp-dict-entry-head';

        var titleWrap = document.createElement('div');
        var wordTitle = document.createElement('h3');
        wordTitle.className = 'fp-dict-word';
        wordTitle.textContent = first.word || queriedWord;
        titleWrap.appendChild(wordTitle);

        var phonetic = findPhoneticText(first);
        if (phonetic !== '') {
            var ipa = document.createElement('span');
            ipa.className = 'fp-dict-ipa';
            ipa.textContent = phonetic;
            titleWrap.appendChild(ipa);
        }

        var audioUrl = findAudioUrl(first);
        var audioBtn = document.createElement('button');
        audioBtn.type = 'button';
        audioBtn.className = 'fp-btn fp-btn-secondary fp-btn-sm';
        audioBtn.textContent = 'Pronunciar';
        audioBtn.addEventListener('click', function () {
            if (audioUrl !== '') {
                var audio = new Audio(audioUrl);
                audio.play().catch(function () {
                    speakFallback(first.word || queriedWord);
                });
            } else {
                speakFallback(first.word || queriedWord);
            }
        });

        header.appendChild(titleWrap);
        header.appendChild(audioBtn);
        bodyEl.appendChild(header);

        var meanings = Array.isArray(first.meanings) ? first.meanings.slice(0, 3) : [];
        meanings.forEach(function (meaning) {
            var block = document.createElement('div');
            block.className = 'fp-dict-meaning';

            var pos = document.createElement('span');
            pos.className = 'fp-badge';
            pos.textContent = meaning.partOfSpeech || 'word';
            block.appendChild(pos);

            var list = document.createElement('ul');
            list.className = 'fp-dict-defs';

            var defs = Array.isArray(meaning.definitions) ? meaning.definitions.slice(0, 2) : [];
            defs.forEach(function (def) {
                var li = document.createElement('li');
                var defText = document.createElement('p');
                defText.style.margin = '0.35rem 0 0.2rem';
                defText.textContent = def.definition || '';
                li.appendChild(defText);

                if (def.example) {
                    var ex = document.createElement('p');
                    ex.className = 'fp-help-text';
                    ex.style.margin = '0';
                    ex.textContent = 'Ej: "' + def.example + '"';
                    li.appendChild(ex);
                }
                list.appendChild(li);
            });

            block.appendChild(list);
            bodyEl.appendChild(block);
        });
    }

    function initDictionaryDrawer() {
        var drawer = document.querySelector('[data-dictionary-drawer]');
        var backdrop = document.querySelector('[data-dictionary-backdrop]');
        if (!drawer || !backdrop) {
            return;
        }

        var form = drawer.querySelector('[data-dictionary-form]');
        var input = drawer.querySelector('[data-dictionary-input]');
        var body = drawer.querySelector('[data-dictionary-body]');
        var closeBtn = drawer.querySelector('[data-dictionary-close]');

        function openDrawer(initialWord) {
            backdrop.hidden = false;
            drawer.hidden = false;
            if (initialWord) {
                input.value = initialWord;
                lookupWord(initialWord);
            } else {
                input.focus();
            }
        }

        function closeDrawer() {
            drawer.hidden = true;
            backdrop.hidden = true;
        }

        window.FluentPaceDictionary = {
            open: openDrawer,
            close: closeDrawer
        };

        async function lookupWord(rawWord) {
            var word = normalizeWord(rawWord);
            if (!word) {
                body.textContent = '';
                var emptyMsg = document.createElement('p');
                emptyMsg.className = 'fp-card-text';
                emptyMsg.textContent = 'Escribe una palabra en inglés para consultar su fonética y significado.';
                body.appendChild(emptyMsg);
                return;
            }

            var cached = readCache(word);
            if (cached) {
                renderEntries(body, cached, word);
                return;
            }

            body.textContent = '';
            var loading = document.createElement('p');
            loading.className = 'fp-card-text';
            loading.textContent = 'Consultando diccionario para "' + word + '"...';
            body.appendChild(loading);

            try {
                var res = await fetch('https://api.dictionaryapi.dev/api/v2/entries/en/' + encodeURIComponent(word));
                if (!res.ok) {
                    throw new Error(res.status === 404
                        ? 'No encontramos una entrada directa para "' + word + '". Prueba con una palabra base.'
                        : 'No se pudo conectar con Free Dictionary API.');
                }

                var entries = await res.json();
                if (!Array.isArray(entries) || entries.length === 0) {
                    throw new Error('Sin resultados para "' + word + '".');
                }

                writeCache(word, entries);
                renderEntries(body, entries, word);
            } catch (err) {
                body.textContent = '';
                var errBox = document.createElement('div');
                errBox.className = 'fp-alert fp-alert-info';
                errBox.textContent = err.message || 'Error al consultar el diccionario.';
                body.appendChild(errBox);
            }
        }

        document.addEventListener('click', function (event) {
            var vocabTrigger = event.target.closest('[data-vocab-word]');
            if (vocabTrigger) {
                var word = vocabTrigger.getAttribute('data-vocab-word') || vocabTrigger.textContent;
                openDrawer(word);
                return;
            }

            if (event.target.closest('[data-open-dictionary]')) {
                openDrawer('');
            }
        });

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                lookupWord(input.value);
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', closeDrawer);
        }

        backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !drawer.hidden) {
                closeDrawer();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initDictionaryDrawer);
})();
