(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    var CONTRACTION_RULES = [
        [/\bi'm\b/g, 'i am'],
        [/\bim\b/g, 'i am'],
        [/\byou're\b/g, 'you are'],
        [/\byoure\b/g, 'you are'],
        [/\bwe're\b/g, 'we are'],
        [/\bthey're\b/g, 'they are'],
        [/\btheyre\b/g, 'they are'],
        [/\bhe's\b/g, 'he is'],
        [/\bhes\b/g, 'he is'],
        [/\bshe's\b/g, 'she is'],
        [/\bshes\b/g, 'she is'],
        [/\bit's\b/g, 'it is'],
        [/\bthat's\b/g, 'that is'],
        [/\bthere's\b/g, 'there is'],
        [/\bwhat's\b/g, 'what is'],
        [/\bwho's\b/g, 'who is'],
        [/\bwhere's\b/g, 'where is'],
        [/\bi've\b/g, 'i have'],
        [/\byou've\b/g, 'you have'],
        [/\bwe've\b/g, 'we have'],
        [/\bthey've\b/g, 'they have'],
        [/\bi'll\b/g, 'i will'],
        [/\byou'll\b/g, 'you will'],
        [/\bhe'll\b/g, 'he will'],
        [/\bshe'll\b/g, 'she will'],
        [/\bwe'll\b/g, 'we will'],
        [/\bthey'll\b/g, 'they will'],
        [/\bi'd\b/g, 'i would'],
        [/\byou'd\b/g, 'you would'],
        [/\bhe'd\b/g, 'he would'],
        [/\bshe'd\b/g, 'she would'],
        [/\bwe'd\b/g, 'we would'],
        [/\bthey'd\b/g, 'they would'],
        [/\bcan't\b/g, 'cannot'],
        [/\bcant\b/g, 'cannot'],
        [/\bcan not\b/g, 'cannot'],
        [/\bwon't\b/g, 'will not'],
        [/\bwont\b/g, 'will not'],
        [/\bdon't\b/g, 'do not'],
        [/\bdont\b/g, 'do not'],
        [/\bdoesn't\b/g, 'does not'],
        [/\bdoesnt\b/g, 'does not'],
        [/\bdidn't\b/g, 'did not'],
        [/\bdidnt\b/g, 'did not'],
        [/\bisn't\b/g, 'is not'],
        [/\bisnt\b/g, 'is not'],
        [/\baren't\b/g, 'are not'],
        [/\barent\b/g, 'are not'],
        [/\bwasn't\b/g, 'was not'],
        [/\bwasnt\b/g, 'was not'],
        [/\bweren't\b/g, 'were not'],
        [/\bwerent\b/g, 'were not'],
        [/\bhaven't\b/g, 'have not'],
        [/\bhavent\b/g, 'have not'],
        [/\bhasn't\b/g, 'has not'],
        [/\bhasnt\b/g, 'has not'],
        [/\bhadn't\b/g, 'had not'],
        [/\bhadnt\b/g, 'had not'],
        [/\bcouldn't\b/g, 'could not'],
        [/\bcouldnt\b/g, 'could not'],
        [/\bwouldn't\b/g, 'would not'],
        [/\bwouldnt\b/g, 'would not'],
        [/\bshouldn't\b/g, 'should not'],
        [/\bshouldnt\b/g, 'should not'],
        [/\blet's\b/g, 'let us']
    ];

    function normalizeText(raw) {
        var text = String(raw || '')
            .replace(/[\u2018\u2019]/g, "'")
            .toLowerCase();

        for (var i = 0; i < CONTRACTION_RULES.length; i++) {
            text = text.replace(CONTRACTION_RULES[i][0], CONTRACTION_RULES[i][1]);
        }

        return text
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function tokenize(raw) {
        var normalized = normalizeText(raw);
        return normalized === '' ? [] : normalized.split(' ');
    }

    function buildWordDiff(expectedWords, givenWords) {
        var m = expectedWords.length;
        var n = givenWords.length;
        var dp = [];
        var i;
        var j;

        for (i = 0; i <= m; i++) {
            dp[i] = new Array(n + 1);
            for (j = 0; j <= n; j++) {
                dp[i][j] = 0;
            }
        }

        for (i = m - 1; i >= 0; i--) {
            for (j = n - 1; j >= 0; j--) {
                if (expectedWords[i] === givenWords[j]) {
                    dp[i][j] = dp[i + 1][j + 1] + 1;
                } else {
                    dp[i][j] = dp[i + 1][j] >= dp[i][j + 1] ? dp[i + 1][j] : dp[i][j + 1];
                }
            }
        }

        var ops = [];
        var mismatchedWords = [];
        i = 0;
        j = 0;

        while (i < m && j < n) {
            if (expectedWords[i] === givenWords[j]) {
                ops.push({ type: 'match', word: expectedWords[i] });
                i++;
                j++;
            } else if (dp[i + 1][j] >= dp[i][j + 1]) {
                ops.push({ type: 'missing', word: expectedWords[i] });
                mismatchedWords.push(expectedWords[i]);
                i++;
            } else {
                ops.push({ type: 'wrong', word: givenWords[j] });
                mismatchedWords.push(givenWords[j]);
                j++;
            }
        }

        while (i < m) {
            ops.push({ type: 'missing', word: expectedWords[i] });
            mismatchedWords.push(expectedWords[i]);
            i++;
        }

        while (j < n) {
            ops.push({ type: 'wrong', word: givenWords[j] });
            mismatchedWords.push(givenWords[j]);
            j++;
        }

        return {
            ops: ops,
            mismatchedWords: mismatchedWords
        };
    }

    function evaluateAgainstCandidates(candidates, givenRaw) {
        var givenWords = tokenize(givenRaw);
        var best = null;

        for (var i = 0; i < candidates.length; i++) {
            var candidate = candidates[i];
            var expectedWords = tokenize(candidate);
            var diff = buildWordDiff(expectedWords, givenWords);

            if (diff.mismatchedWords.length === 0 && expectedWords.length === givenWords.length) {
                return {
                    isCorrect: true,
                    expected: candidate,
                    ops: diff.ops,
                    mismatchedWords: []
                };
            }

            if (best === null || diff.mismatchedWords.length < best.mismatchedWords.length) {
                best = {
                    isCorrect: false,
                    expected: candidate,
                    ops: diff.ops,
                    mismatchedWords: diff.mismatchedWords
                };
            }
        }

        return best || {
            isCorrect: false,
            expected: candidates[0] || '',
            ops: [],
            mismatchedWords: []
        };
    }

    function getSpeechHelper() {
        if (window.FluentPace && window.FluentPace.speech) {
            return window.FluentPace.speech;
        }
        return null;
    }

    window.FluentPaceEngine.dictation = function (container, exercise, onResult) {
        var speechHelper = getSpeechHelper();
        if (speechHelper) {
            speechHelper.stop();
        } else if (window.speechSynthesis) {
            window.speechSynthesis.cancel();
        }

        var phrase = String(exercise.phrase || '').trim();
        var translation = typeof exercise.translation === 'string' ? exercise.translation.trim() : '';
        var variants = Array.isArray(exercise.accepted_variants)
            ? exercise.accepted_variants.filter(function (v) {
                return typeof v === 'string' && v.trim() !== '';
            })
            : [];
        var candidates = [phrase].concat(variants);

        var synthSupported = speechHelper
            ? speechHelper.isSupported()
            : (typeof window.speechSynthesis !== 'undefined' && typeof SpeechSynthesisUtterance !== 'undefined');

        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card fp-dictation-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge fp-badge-accent';
        badge.textContent = 'Dictado';

        var instruction = document.createElement('p');
        instruction.className = 'fp-exercise-prompt';
        instruction.textContent = 'Escucha la frase en inglés y escríbela exactamente como la oyes:';

        var audioControls = document.createElement('div');
        audioControls.className = 'fp-speech-controls fp-dictation-controls';

        var normalBtn = document.createElement('button');
        normalBtn.type = 'button';
        normalBtn.className = 'fp-btn fp-btn-secondary';
        normalBtn.textContent = 'Escuchar normal (1.0x)';
        normalBtn.disabled = !synthSupported;

        var slowBtn = document.createElement('button');
        slowBtn.type = 'button';
        slowBtn.className = 'fp-btn fp-btn-secondary';
        slowBtn.textContent = 'Escuchar lento (0.7x)';
        slowBtn.disabled = !synthSupported;

        function speak(rate) {
            if (!synthSupported || phrase === '') {
                return;
            }
            if (speechHelper) {
                speechHelper.speak(phrase, { rate: rate });
                return;
            }
            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(phrase);
            utterance.lang = 'en-US';
            utterance.rate = rate;
            window.speechSynthesis.speak(utterance);
        }

        normalBtn.addEventListener('click', function () {
            speak(1.0);
        });

        slowBtn.addEventListener('click', function () {
            speak(0.7);
        });

        audioControls.appendChild(normalBtn);
        audioControls.appendChild(slowBtn);

        var fallbackBox = document.createElement('div');
        fallbackBox.className = 'fp-dictation-fallback';
        fallbackBox.hidden = synthSupported;

        if (!synthSupported) {
            var fallbackNote = document.createElement('p');
            fallbackNote.className = 'fp-help-text';
            fallbackNote.textContent = 'La reproducción de voz (TTS) no está disponible en este navegador. Puedes mostrar la frase para practicar la escritura.';

            var revealBtn = document.createElement('button');
            revealBtn.type = 'button';
            revealBtn.className = 'fp-btn fp-btn-secondary';
            revealBtn.textContent = 'Mostrar frase';

            var revealText = document.createElement('p');
            revealText.className = 'fp-dictation-phrase-reveal';
            revealText.textContent = phrase;
            revealText.hidden = true;

            revealBtn.addEventListener('click', function () {
                revealText.hidden = !revealText.hidden;
                revealBtn.textContent = revealText.hidden ? 'Mostrar frase' : 'Ocultar frase';
            });

            fallbackBox.appendChild(fallbackNote);
            fallbackBox.appendChild(revealBtn);
            fallbackBox.appendChild(revealText);
        }

        var inputGroup = document.createElement('div');
        inputGroup.className = 'fp-dictation-input-group';

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'fp-dictation-input';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.placeholder = 'Escribe aquí la frase en inglés...';
        input.setAttribute('aria-label', 'Escribe la frase que escuchaste');

        inputGroup.appendChild(input);

        var actions = document.createElement('div');
        actions.className = 'fp-actions fp-dictation-actions';

        var checkBtn = document.createElement('button');
        checkBtn.type = 'button';
        checkBtn.className = 'fp-btn fp-btn-primary';
        checkBtn.textContent = 'Comprobar';
        actions.appendChild(checkBtn);

        var feedback = document.createElement('div');
        feedback.className = 'fp-feedback-box fp-dictation-feedback';
        feedback.hidden = true;

        var submitted = false;

        function renderFeedback(result, givenRaw) {
            feedback.hidden = false;
            feedback.textContent = '';
            feedback.className = 'fp-feedback-box fp-dictation-feedback ' + (result.isCorrect ? 'is-correct' : 'is-wrong');

            var heading = document.createElement('p');
            heading.className = 'fp-dictation-feedback-title';
            heading.textContent = result.isCorrect
                ? '¡Excelente! Transcribiste la frase correctamente.'
                : 'Revisa las diferencias palabra por palabra:';
            feedback.appendChild(heading);

            if (!result.isCorrect && result.ops.length > 0) {
                var diffRow = document.createElement('div');
                diffRow.className = 'fp-dictation-diff';
                diffRow.setAttribute('aria-label', 'Comparación palabra por palabra');

                result.ops.forEach(function (item) {
                    var chip = document.createElement('span');
                    chip.className = 'fp-dictation-word is-' + item.type;
                    chip.textContent = item.word;
                    diffRow.appendChild(chip);
                });

                feedback.appendChild(diffRow);

                var legend = document.createElement('p');
                legend.className = 'fp-dictation-legend';
                legend.textContent = 'Verde: correcta · Rojo tachado: sobrante o distinta · Ámbar: faltante';
                feedback.appendChild(legend);
            }

            var expectedLine = document.createElement('p');
            expectedLine.className = 'fp-dictation-expected';
            expectedLine.textContent = 'Frase original: ' + phrase;
            feedback.appendChild(expectedLine);

            if (translation !== '') {
                var transLine = document.createElement('p');
                transLine.className = 'fp-dictation-translation';
                transLine.textContent = 'Traducción: ' + translation;
                feedback.appendChild(transLine);
            }
        }

        function evaluate() {
            if (submitted) {
                return;
            }

            var givenRaw = input.value.trim();
            if (givenRaw === '') {
                input.focus();
                return;
            }

            submitted = true;
            input.disabled = true;
            checkBtn.disabled = true;

            var result = evaluateAgainstCandidates(candidates, givenRaw);
            renderFeedback(result, givenRaw);

            onResult({
                isCorrect: result.isCorrect,
                detail: {
                    expected: phrase,
                    given: givenRaw,
                    mismatchedWords: result.mismatchedWords
                }
            });
        }

        checkBtn.addEventListener('click', evaluate);
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                evaluate();
            }
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(instruction);
        wrapper.appendChild(audioControls);
        if (!synthSupported) {
            wrapper.appendChild(fallbackBox);
        }
        wrapper.appendChild(inputGroup);
        wrapper.appendChild(actions);
        wrapper.appendChild(feedback);
        container.appendChild(wrapper);
    };
})();
