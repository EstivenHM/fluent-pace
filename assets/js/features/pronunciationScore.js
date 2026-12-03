(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    var STYLE_ELEMENT_ID = 'fp-pronunciation-score-styles';

    var CONTRACTION_MAP = [
        [/\bi'm\b/g, 'i am'],
        [/\byou're\b/g, 'you are'],
        [/\bwe're\b/g, 'we are'],
        [/\bthey're\b/g, 'they are'],
        [/\bhe's\b/g, 'he is'],
        [/\bshe's\b/g, 'she is'],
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
        [/\bwon't\b/g, 'will not'],
        [/\bdon't\b/g, 'do not'],
        [/\bdoesn't\b/g, 'does not'],
        [/\bdidn't\b/g, 'did not'],
        [/\bisn't\b/g, 'is not'],
        [/\baren't\b/g, 'are not'],
        [/\bwasn't\b/g, 'was not'],
        [/\bweren't\b/g, 'were not'],
        [/\bhaven't\b/g, 'have not'],
        [/\bhasn't\b/g, 'has not'],
        [/\bhadn't\b/g, 'had not'],
        [/\bcouldn't\b/g, 'could not'],
        [/\bwouldn't\b/g, 'would not'],
        [/\bshouldn't\b/g, 'should not'],
        [/\blet's\b/g, 'let us']
    ];

    function normalizeText(text) {
        var normalized = String(text || '')
            .replace(/[\u2018\u2019]/g, "'")
            .toLowerCase();

        for (var i = 0; i < CONTRACTION_MAP.length; i++) {
            normalized = normalized.replace(CONTRACTION_MAP[i][0], CONTRACTION_MAP[i][1]);
        }

        return normalized
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function tokenizeExpected(expectedPhrase) {
        var rawTokens = String(expectedPhrase || '').trim().split(/\s+/).filter(Boolean);
        var tokens = [];

        for (var i = 0; i < rawTokens.length; i++) {
            var raw = rawTokens[i];
            var norm = normalizeText(raw);
            if (norm === '') {
                continue;
            }
            var parts = norm.split(' ').filter(Boolean);
            if (parts.length === 1) {
                var cleanDisplay = raw.replace(/^[^a-zA-Z0-9']+|[^a-zA-Z0-9']+$/g, '');
                tokens.push({
                    word: cleanDisplay || parts[0],
                    normalized: parts[0]
                });
            } else {
                for (var j = 0; j < parts.length; j++) {
                    tokens.push({
                        word: parts[j],
                        normalized: parts[j]
                    });
                }
            }
        }

        return tokens;
    }

    function levenshtein(a, b) {
        var s = String(a || '');
        var t = String(b || '');

        if (s === t) {
            return 0;
        }
        var m = s.length;
        var n = t.length;
        if (m === 0) {
            return n;
        }
        if (n === 0) {
            return m;
        }

        var prev = new Array(n + 1);
        var curr = new Array(n + 1);

        for (var j = 0; j <= n; j++) {
            prev[j] = j;
        }

        for (var i = 1; i <= m; i++) {
            curr[0] = i;
            var sChar = s.charAt(i - 1);

            for (var k = 1; k <= n; k++) {
                var cost = sChar === t.charAt(k - 1) ? 0 : 1;
                var del = prev[k] + 1;
                var ins = curr[k - 1] + 1;
                var sub = prev[k - 1] + cost;
                curr[k] = del < ins ? (del < sub ? del : sub) : (ins < sub ? ins : sub);
            }

            var tmp = prev;
            prev = curr;
            curr = tmp;
        }

        return prev[n];
    }

    function wordSimilarity(expectedWord, spokenWord) {
        if (expectedWord === spokenWord) {
            return 1;
        }
        var maxLen = Math.max(expectedWord.length, spokenWord.length);
        if (maxLen === 0) {
            return 1;
        }
        var dist = levenshtein(expectedWord, spokenWord);
        return Math.max(0, 1 - (dist / maxLen));
    }

    function classifySimilarity(similarity) {
        if (similarity >= 0.85) {
            return 'ok';
        }
        if (similarity >= 0.6) {
            return 'close';
        }
        return 'miss';
    }

    function score(expectedPhrase, spokenTranscript) {
        var expectedTokens = tokenizeExpected(expectedPhrase);
        var spokenWords = normalizeText(spokenTranscript).split(' ').filter(Boolean);

        var m = expectedTokens.length;
        var n = spokenWords.length;

        if (m === 0) {
            return {
                percentage: 0,
                words: [],
                expected: String(expectedPhrase || ''),
                spoken: String(spokenTranscript || ''),
                counts: { ok: 0, close: 0, miss: 0, total: 0 }
            };
        }

        var GAP_PENALTY = -0.15;
        var dp = new Array(m + 1);
        var move = new Array(m + 1);

        for (var i = 0; i <= m; i++) {
            dp[i] = new Array(n + 1);
            move[i] = new Array(n + 1);
            dp[i][0] = i * GAP_PENALTY;
            move[i][0] = 1; // up (missed expected word)
        }
        for (var j = 0; j <= n; j++) {
            dp[0][j] = j * GAP_PENALTY;
            move[0][j] = 2; // left (extra spoken word)
        }
        move[0][0] = 0;

        for (var r = 1; r <= m; r++) {
            var expNorm = expectedTokens[r - 1].normalized;
            for (var c = 1; c <= n; c++) {
                var sim = wordSimilarity(expNorm, spokenWords[c - 1]);
                var diagScore = dp[r - 1][c - 1] + sim;
                var upScore = dp[r - 1][c] + GAP_PENALTY;
                var leftScore = dp[r][c - 1] + GAP_PENALTY;

                if (diagScore >= upScore && diagScore >= leftScore) {
                    dp[r][c] = diagScore;
                    move[r][c] = 0; // diag
                } else if (upScore >= leftScore) {
                    dp[r][c] = upScore;
                    move[r][c] = 1; // up
                } else {
                    dp[r][c] = leftScore;
                    move[r][c] = 2; // left
                }
            }
        }

        var aligned = [];
        var ri = m;
        var ci = n;

        while (ri > 0 || ci > 0) {
            var dir = move[ri][ci];
            if (ri > 0 && ci > 0 && dir === 0) {
                var expToken = expectedTokens[ri - 1];
                var spkWord = spokenWords[ci - 1];
                var s = wordSimilarity(expToken.normalized, spkWord);
                aligned.push({
                    word: expToken.word,
                    expected: expToken.normalized,
                    spoken: spkWord,
                    similarity: s,
                    status: classifySimilarity(s)
                });
                ri -= 1;
                ci -= 1;
            } else if (ri > 0 && (ci === 0 || dir === 1)) {
                var missedToken = expectedTokens[ri - 1];
                aligned.push({
                    word: missedToken.word,
                    expected: missedToken.normalized,
                    spoken: '',
                    similarity: 0,
                    status: 'miss'
                });
                ri -= 1;
            } else {
                ci -= 1;
            }
        }

        aligned.reverse();

        var sumSim = 0;
        var counts = { ok: 0, close: 0, miss: 0, total: aligned.length };

        for (var w = 0; w < aligned.length; w++) {
            sumSim += aligned[w].similarity;
            counts[aligned[w].status] += 1;
        }

        var percentage = Math.round(Math.max(0, Math.min(1, sumSim / aligned.length)) * 100);

        return {
            percentage: percentage,
            words: aligned,
            expected: String(expectedPhrase || ''),
            spoken: String(spokenTranscript || ''),
            counts: counts
        };
    }

    function ensureStyles() {
        if (typeof document === 'undefined' || !document.head) {
            return;
        }
        if (document.getElementById(STYLE_ELEMENT_ID)) {
            return;
        }

        var style = document.createElement('style');
        style.id = STYLE_ELEMENT_ID;
        style.textContent = [
            '.fp-pron-breakdown {',
            '  margin-top: 0.75rem;',
            '  padding-top: 0.75rem;',
            '  border-top: 1px solid var(--fp-border);',
            '  display: flex;',
            '  flex-direction: column;',
            '  gap: 0.55rem;',
            '}',
            '.fp-pron-header {',
            '  display: flex;',
            '  flex-wrap: wrap;',
            '  align-items: center;',
            '  justify-content: space-between;',
            '  gap: 0.5rem;',
            '}',
            '.fp-pron-badge {',
            '  display: inline-flex;',
            '  align-items: center;',
            '  padding: 0.2rem 0.65rem;',
            '  border-radius: 999px;',
            '  font-size: 0.84rem;',
            '  font-weight: 700;',
            '  border: 1px solid var(--fp-border);',
            '  background-color: var(--fp-surface);',
            '  color: var(--fp-text);',
            '}',
            '.fp-pron-badge.is-ok {',
            '  background-color: var(--fp-success-soft);',
            '  border-color: var(--fp-success);',
            '  color: var(--fp-text);',
            '}',
            '.fp-pron-badge.is-close {',
            '  background-color: var(--fp-streak-soft);',
            '  border-color: var(--fp-streak);',
            '  color: var(--fp-text);',
            '}',
            '.fp-pron-badge.is-miss {',
            '  background-color: var(--fp-danger-soft);',
            '  border-color: var(--fp-danger);',
            '  color: var(--fp-text);',
            '}',
            '.fp-pron-summary {',
            '  font-size: 0.82rem;',
            '  color: var(--fp-text-muted);',
            '  font-weight: 600;',
            '}',
            '.fp-pron-words {',
            '  display: flex;',
            '  flex-wrap: wrap;',
            '  gap: 0.4rem;',
            '}',
            '.fp-pron-word {',
            '  display: inline-flex;',
            '  align-items: center;',
            '  padding: 0.22rem 0.55rem;',
            '  border-radius: 0.45rem;',
            '  font-size: 0.9rem;',
            '  font-weight: 600;',
            '  border: 1px solid var(--fp-border);',
            '  color: var(--fp-text);',
            '}',
            '.fp-pron-word.is-ok {',
            '  background-color: var(--fp-success-soft);',
            '  border-color: var(--fp-success);',
            '}',
            '.fp-pron-word.is-close {',
            '  background-color: var(--fp-streak-soft);',
            '  border-color: var(--fp-streak);',
            '}',
            '.fp-pron-word.is-miss {',
            '  background-color: var(--fp-danger-soft);',
            '  border-color: var(--fp-danger);',
            '  text-decoration: underline wavy var(--fp-danger);',
            '  text-underline-offset: 2px;',
            '}',
            '.fp-pron-legend {',
            '  display: flex;',
            '  flex-wrap: wrap;',
            '  gap: 0.75rem;',
            '  font-size: 0.78rem;',
            '  color: var(--fp-text-muted);',
            '}',
            '.fp-pron-legend-item {',
            '  display: inline-flex;',
            '  align-items: center;',
            '  gap: 0.3rem;',
            '}',
            '.fp-pron-dot {',
            '  width: 0.55rem;',
            '  height: 0.55rem;',
            '  border-radius: 999px;',
            '  display: inline-block;',
            '}',
            '.fp-pron-dot.is-ok { background-color: var(--fp-success); }',
            '.fp-pron-dot.is-close { background-color: var(--fp-streak); }',
            '.fp-pron-dot.is-miss { background-color: var(--fp-danger); }'
        ].join('\n');

        document.head.appendChild(style);
    }

    function renderBreakdown(container, result) {
        if (!container || !result || !Array.isArray(result.words) || result.words.length === 0) {
            return null;
        }

        ensureStyles();

        var pct = typeof result.percentage === 'number' ? Math.round(result.percentage) : 0;
        var overallStatus = classifySimilarity(pct / 100);

        var root = document.createElement('div');
        root.className = 'fp-pron-breakdown';

        var header = document.createElement('div');
        header.className = 'fp-pron-header';

        var badge = document.createElement('span');
        badge.className = 'fp-pron-badge is-' + overallStatus;
        badge.textContent = 'Pronunciación: ' + pct + '%';
        header.appendChild(badge);

        var okCount = result.counts && typeof result.counts.ok === 'number' ? result.counts.ok : 0;
        var summary = document.createElement('span');
        summary.className = 'fp-pron-summary';
        summary.textContent = okCount + '/' + result.words.length + ' palabras precisas';
        header.appendChild(summary);

        var wordsRow = document.createElement('div');
        wordsRow.className = 'fp-pron-words';
        wordsRow.setAttribute('role', 'list');
        wordsRow.setAttribute('aria-label', 'Desglose de pronunciación por palabra');

        for (var i = 0; i < result.words.length; i++) {
            var item = result.words[i];
            var status = item.status === 'ok' || item.status === 'close' ? item.status : 'miss';

            var chip = document.createElement('span');
            chip.className = 'fp-pron-word is-' + status;
            chip.setAttribute('role', 'listitem');
            chip.textContent = item.word;

            var wordPct = Math.round((item.similarity || 0) * 100);
            if (status === 'ok') {
                chip.title = 'Precisa (' + wordPct + '%)';
            } else if (status === 'close') {
                chip.title = item.spoken
                    ? ('Cercana (' + wordPct + '%) · escuchado: "' + item.spoken + '"')
                    : ('Cercana (' + wordPct + '%)');
            } else {
                chip.title = item.spoken
                    ? ('Escuchado: "' + item.spoken + '" (' + wordPct + '%)')
                    : 'Palabra omitida o no reconocida';
            }

            wordsRow.appendChild(chip);
        }

        var legend = document.createElement('div');
        legend.className = 'fp-pron-legend';

        var legendEntries = [
            { status: 'ok', label: 'Precisa' },
            { status: 'close', label: 'Cercana' },
            { status: 'miss', label: 'Por mejorar' }
        ];

        for (var l = 0; l < legendEntries.length; l++) {
            var legendItem = document.createElement('span');
            legendItem.className = 'fp-pron-legend-item';

            var dot = document.createElement('span');
            dot.className = 'fp-pron-dot is-' + legendEntries[l].status;
            dot.setAttribute('aria-hidden', 'true');

            var labelText = document.createElement('span');
            labelText.textContent = legendEntries[l].label;

            legendItem.appendChild(dot);
            legendItem.appendChild(labelText);
            legend.appendChild(legendItem);
        }

        root.appendChild(header);
        root.appendChild(wordsRow);
        root.appendChild(legend);

        container.appendChild(root);
        return root;
    }

    window.FluentPaceEngine.pronunciationScore = {
        levenshtein: levenshtein,
        score: score,
        renderBreakdown: renderBreakdown
    };
})();
