(function () {
    'use strict';

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    async function apiRequest(url, method, payload) {
        var headers = {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken()
        };

        var options = {
            method: method,
            credentials: 'same-origin',
            headers: headers
        };

        if (payload !== undefined && payload !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }

        var response = await fetch(url, options);
        var data = null;

        try {
            data = await response.json();
        } catch (err) {
            data = { ok: false, error: 'Respuesta inválida del servidor.' };
        }

        if (!response.ok) {
            var message = (data && data.error) ? data.error : 'Error HTTP ' + response.status;
            var error = new Error(message);
            error.status = response.status;
            error.payload = data;
            throw error;
        }

        return data;
    }

    var THEME_STORAGE_KEY = 'fp_theme';

    function getActiveTheme() {
        var attr = document.documentElement.getAttribute('data-theme');
        if (attr === 'dark' || attr === 'light') {
            return attr;
        }
        try {
            var saved = localStorage.getItem(THEME_STORAGE_KEY);
            if (saved === 'dark' || saved === 'light') {
                return saved;
            }
        } catch (err) {
            // Ignore storage errors
        }
        return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
            ? 'dark'
            : 'light';
    }

    function applyTheme(theme, persist) {
        var resolved = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', resolved);

        if (persist) {
            try {
                localStorage.setItem(THEME_STORAGE_KEY, resolved);
            } catch (err) {
                // Ignore storage errors
            }
        }

        var isDark = resolved === 'dark';
        var buttons = document.querySelectorAll('[data-theme-toggle]');
        buttons.forEach(function (btn) {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('title', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
            var iconEl = btn.querySelector('[data-theme-icon]');
            var labelEl = btn.querySelector('[data-theme-label]');
            if (iconEl) {
                iconEl.textContent = isDark ? '\u2600' : '\u263E';
            }
            if (labelEl) {
                labelEl.textContent = isDark ? 'Claro' : 'Oscuro';
            }
        });
    }

    function initThemeToggle() {
        applyTheme(getActiveTheme(), false);

        var buttons = document.querySelectorAll('[data-theme-toggle]');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var nextTheme = getActiveTheme() === 'dark' ? 'light' : 'dark';
                applyTheme(nextTheme, true);
            });
        });
    }

    function initMobileNav() {
        var toggle = document.querySelector('[data-nav-toggle]');
        var menu = document.querySelector('[data-nav-menu]');
        if (!toggle || !menu) {
            return;
        }

        toggle.addEventListener('click', function () {
            var isOpen = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    var VOICE_STORAGE_KEY = 'fp_tts_voice_v1';
    var voiceListeners = [];
    var voicesHooked = false;

    function isSpeechSynthSupported() {
        return typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined';
    }

    function scoreEnglishVoice(voice) {
        if (!voice || !/^en([-_]|$)/i.test(String(voice.lang || ''))) {
            return -1000;
        }

        var name = String(voice.name || '');
        var lang = String(voice.lang || '');

        if (/(espeak|albert|bad news|bahh|bells|boing|bubbles|cellos|fred|good news|jester|organ|superstar|trinoids|whisper|wobble|zarvox)/i.test(name)) {
            return -500;
        }

        var score = 0;

        if (/(natural|neural|online|enhanced|premium|wavenet|studio)/i.test(name)) {
            score += 100;
        } else if (/^google us english$/i.test(name) || /google uk english female/i.test(name)) {
            score += 95;
        }

        if (/(aria|jenny|ava|emma|sonia|libby|michelle|ana\b|sara|clara|emily|natasha|samantha|allison|karen|moira|tessa|victoria|nicky|susan|zira|eva\b|hazel|catherine|linda|female|google us english)/i.test(name)) {
            score += 65;
        }

        if (/(david|mark|guy|christopher|eric|roger|steffan|andrew|brian|ryan|thomas|george|daniel|alex\b|aaron|arthur|oliver|\bmale\b)/i.test(name)) {
            score -= 45;
        }

        if (/microsoft (david|mark|george)/i.test(name)) {
            score -= 35;
        }

        if (/^en[-_]US$/i.test(lang)) {
            score += 25;
        } else if (/^en[-_]GB$/i.test(lang)) {
            score += 15;
        } else if (/^en[-_](AU|CA)$/i.test(lang)) {
            score += 10;
        } else {
            score += 5;
        }

        if (voice.localService === false) {
            score += 15;
        }

        return score;
    }

    function getEnglishVoices() {
        if (!isSpeechSynthSupported() || typeof window.speechSynthesis.getVoices !== 'function') {
            return [];
        }

        var voices = window.speechSynthesis.getVoices() || [];
        return voices
            .filter(function (v) {
                return v && /^en([-_]|$)/i.test(String(v.lang || ''));
            })
            .sort(function (a, b) {
                return scoreEnglishVoice(b) - scoreEnglishVoice(a);
            });
    }

    function readSavedVoiceId() {
        try {
            return localStorage.getItem(VOICE_STORAGE_KEY) || '';
        } catch (err) {
            return '';
        }
    }

    function setPreferredVoice(voiceId) {
        try {
            if (!voiceId) {
                localStorage.removeItem(VOICE_STORAGE_KEY);
            } else {
                localStorage.setItem(VOICE_STORAGE_KEY, String(voiceId));
            }
        } catch (err) {
            // Ignore storage errors in private browsing modes
        }
    }

    function getPreferredVoice() {
        var englishVoices = getEnglishVoices();
        if (englishVoices.length === 0) {
            return null;
        }

        var savedId = readSavedVoiceId();
        if (savedId) {
            var match = englishVoices.find(function (v) {
                return v.voiceURI === savedId || v.name === savedId;
            });
            if (match) {
                return match;
            }
        }

        return englishVoices[0];
    }

    function ensureVoicesHook() {
        if (voicesHooked || !isSpeechSynthSupported()) {
            return;
        }
        voicesHooked = true;

        var notify = function () {
            var voices = getEnglishVoices();
            voiceListeners.forEach(function (fn) {
                try {
                    fn(voices);
                } catch (err) {
                    // Isolate listener failures
                }
            });
        };

        if (typeof window.speechSynthesis.addEventListener === 'function') {
            window.speechSynthesis.addEventListener('voiceschanged', notify);
        } else {
            window.speechSynthesis.onvoiceschanged = notify;
        }
    }

    function onVoicesReady(callback) {
        if (typeof callback !== 'function') {
            return;
        }
        ensureVoicesHook();
        voiceListeners.push(callback);
        var current = getEnglishVoices();
        if (current.length > 0) {
            callback(current);
        }
    }

    function speakText(text, options) {
        if (!isSpeechSynthSupported()) {
            return false;
        }

        var content = String(text || '').trim();
        if (content === '') {
            return false;
        }

        var opts = options || {};
        var synth = window.speechSynthesis;
        var wasSpeaking = synth.speaking || synth.pending;

        synth.cancel();

        var runSpeak = function () {
            var utterance = new SpeechSynthesisUtterance(content);
            var voice = opts.voice || getPreferredVoice();

            if (voice) {
                utterance.voice = voice;
                utterance.lang = voice.lang || 'en-US';
            } else {
                utterance.lang = opts.lang || 'en-US';
            }

            utterance.rate = typeof opts.rate === 'number' ? opts.rate : 1.0;
            utterance.pitch = typeof opts.pitch === 'number' ? opts.pitch : 1.0;
            utterance.volume = typeof opts.volume === 'number' ? opts.volume : 1.0;

            if (typeof opts.onEnd === 'function') {
                utterance.onend = opts.onEnd;
            }
            if (typeof opts.onError === 'function') {
                utterance.onerror = opts.onError;
            }

            if (synth.paused) {
                synth.resume();
            }
            synth.speak(utterance);
        };

        if (wasSpeaking) {
            window.setTimeout(runSpeak, 40);
        } else {
            runSpeak();
        }

        return true;
    }

    function stopSpeaking() {
        if (isSpeechSynthSupported()) {
            window.speechSynthesis.cancel();
        }
    }

    window.FluentPace = {
        getCsrfToken: getCsrfToken,
        apiRequest: apiRequest,
        apiPost: function (url, payload) {
            return apiRequest(url, 'POST', payload);
        },
        apiDelete: function (url, payload) {
            return apiRequest(url, 'DELETE', payload);
        },
        setTheme: function (theme) {
            applyTheme(theme, true);
        },
        speech: {
            isSupported: isSpeechSynthSupported,
            getEnglishVoices: getEnglishVoices,
            getPreferredVoice: getPreferredVoice,
            setPreferredVoice: setPreferredVoice,
            onVoicesReady: onVoicesReady,
            speak: speakText,
            stop: stopSpeaking
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        initThemeToggle();
        initMobileNav();
    });
})();
