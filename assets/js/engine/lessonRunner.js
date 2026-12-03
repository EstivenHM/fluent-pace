(function () {
    'use strict';

    window.FluentPaceEngine = window.FluentPaceEngine || {};

    function renderFallbackSpeech(container, exercise, onResult, options) {
        var support = (options && options.spanishSupport) ? options.spanishSupport : {};
        var hideSpanish = Boolean(support.hide_spanish);
        var wrapper = document.createElement('div');
        wrapper.className = 'fp-exercise-card';

        var badge = document.createElement('span');
        badge.className = 'fp-badge fp-badge-accent';
        badge.textContent = 'Listening y Speaking';

        var prompt = document.createElement('p');
        prompt.className = 'fp-exercise-prompt';
        prompt.textContent = exercise.phrase || '';

        var translation = document.createElement('p');
        translation.className = 'fp-card-text';
        translation.textContent = exercise.translation || '';

        var note = document.createElement('p');
        note.className = 'fp-help-text';
        note.textContent = 'El módulo interactivo de voz (Web Speech API) se integrará en la siguiente fase.';

        var ackBtn = document.createElement('button');
        ackBtn.type = 'button';
        ackBtn.className = 'fp-btn fp-btn-primary';
        ackBtn.textContent = 'Marcar como practicada';

        ackBtn.addEventListener('click', function () {
            ackBtn.disabled = true;
            onResult({ isCorrect: true });
        });

        wrapper.appendChild(badge);
        wrapper.appendChild(prompt);
        if (exercise.translation && !hideSpanish) {
            wrapper.appendChild(translation);
        }
        wrapper.appendChild(note);
        wrapper.appendChild(ackBtn);
        container.appendChild(wrapper);
    }

    function initLessonRunner() {
        var payloadNode = document.getElementById('fp-lesson-payload');
        if (!payloadNode) {
            return;
        }

        var payload;
        try {
            payload = JSON.parse(payloadNode.textContent || '{}');
        } catch (err) {
            return;
        }

        var exercises = Array.isArray(payload.exercises) ? payload.exercises : [];
        if (exercises.length === 0) {
            return;
        }

        var theorySection = document.querySelector('[data-lesson-theory]');
        var practiceSection = document.querySelector('[data-lesson-practice]');
        var summarySection = document.querySelector('[data-lesson-summary]');
        var startBtn = document.querySelector('[data-start-practice]');
        var backBtn = document.querySelector('[data-back-to-theory]');
        var stage = document.querySelector('[data-exercise-stage]');
        var progressLabel = document.querySelector('[data-progress-label]');
        var progressBar = document.querySelector('[data-progress-bar]');
        var summaryScore = document.querySelector('[data-summary-score]');
        var summaryStatus = document.querySelector('[data-summary-status]');
        var summaryBadge = document.querySelector('[data-summary-badge]');
        var retryLessonBtn = document.querySelector('[data-retry-lesson]');
        var retrySaveBtn = document.querySelector('[data-retry-save]');

        var state = {
            index: 0,
            correctCount: 0,
            flashcards: []
        };

        function cleanupActiveMedia() {
            if (typeof window.FluentPaceEngine.cleanupSpeech === 'function') {
                window.FluentPaceEngine.cleanupSpeech();
            }
        }

        function showSection(sectionName) {
            if (sectionName !== 'practice') {
                cleanupActiveMedia();
            }
            theorySection.hidden = sectionName !== 'theory';
            practiceSection.hidden = sectionName !== 'practice';
            summarySection.hidden = sectionName !== 'summary';

            var order = { theory: 0, practice: 1, summary: 2 };
            var activeIdx = order[sectionName] !== undefined ? order[sectionName] : 0;
            document.querySelectorAll('[data-lesson-step]').forEach(function (stepEl) {
                var key = stepEl.getAttribute('data-lesson-step');
                var stepIdx = order[key] !== undefined ? order[key] : 0;
                stepEl.classList.toggle('is-active', stepIdx === activeIdx);
                stepEl.classList.toggle('is-done', stepIdx < activeIdx);
            });
        }

        function updateProgressBar() {
            var current = state.index + 1;
            var percent = Math.round((state.index / exercises.length) * 100);
            progressLabel.textContent = 'Ejercicio ' + current + ' de ' + exercises.length;
            progressBar.style.width = percent + '%';
        }

        async function saveCompletion() {
            retrySaveBtn.hidden = true;
            summaryStatus.textContent = 'Guardando tu progreso...';

            try {
                var result = await window.FluentPace.apiPost(payload.completeUrl, {
                    correct_count: state.correctCount,
                    total_count: exercises.length,
                    flashcards: state.flashcards
                });

                summaryBadge.textContent = result.is_completed
                    ? '¡Lección completada!'
                    : 'Práctica registrada';

                var details = result.is_completed
                    ? 'Tu progreso ha sido guardado correctamente.'
                    : 'Obtén al menos 60% para marcar la lección como completada.';

                if (result.streak && typeof result.streak.current_streak === 'number') {
                    details += ' Racha actual: ' + result.streak.current_streak + ' día(s).';
                    var navStreak = document.querySelector('[data-navbar-streak]');
                    if (navStreak) {
                        navStreak.textContent = 'Racha: ' + result.streak.current_streak + 'd';
                    }
                }

                if (result.flashcards_synced && result.flashcards_synced > 0) {
                    details += ' Tarjetas guardadas: ' + result.flashcards_synced + '.';
                }

                summaryStatus.textContent = details;
            } catch (err) {
                summaryStatus.textContent = err.message || 'No se pudo guardar el progreso en el servidor.';
                retrySaveBtn.hidden = false;
            }
        }

        function finishLesson() {
            progressBar.style.width = '100%';
            var scorePercent = Math.round((state.correctCount / exercises.length) * 100);
            summaryScore.textContent = scorePercent + '%';
            showSection('summary');
            saveCompletion();
        }

        function renderCurrentExercise() {
            cleanupActiveMedia();

            if (state.index >= exercises.length) {
                finishLesson();
                return;
            }

            updateProgressBar();
            stage.textContent = '';

            var exercise = exercises[state.index] || {};
            var renderer = window.FluentPaceEngine[exercise.type];
            var advanced = false;

            var nextWrap = document.createElement('div');
            nextWrap.className = 'fp-actions';
            nextWrap.style.marginTop = '1rem';
            nextWrap.hidden = true;

            var nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'fp-btn fp-btn-primary';
            nextBtn.textContent = state.index === exercises.length - 1 ? 'Finalizar bloque' : 'Continuar';
            nextBtn.addEventListener('click', function () {
                state.index += 1;
                renderCurrentExercise();
            });
            nextWrap.appendChild(nextBtn);

            function handleResult(result) {
                if (advanced) {
                    return;
                }
                advanced = true;

                if (result && result.isCorrect) {
                    state.correctCount += 1;
                }
                if (result && result.flashcard) {
                    state.flashcards.push(result.flashcard);
                }

                nextWrap.hidden = false;
                nextBtn.focus();
            }

            var exerciseOptions = {
                spanishSupport: (payload && typeof payload.spanishSupport === 'object' && payload.spanishSupport)
                    ? payload.spanishSupport
                    : {}
            };

            if (typeof renderer === 'function') {
                renderer(stage, exercise, handleResult, exerciseOptions);
            } else if (exercise.type === 'listening_speaking') {
                renderFallbackSpeech(stage, exercise, handleResult, exerciseOptions);
            } else {
                handleResult({ isCorrect: true });
            }

            stage.appendChild(nextWrap);
        }

        function startPractice(resetProgress) {
            if (resetProgress) {
                state.index = 0;
                state.correctCount = 0;
                state.flashcards = [];
            }
            showSection('practice');
            renderCurrentExercise();
        }

        if (startBtn) {
            startBtn.addEventListener('click', function () {
                startPractice(state.index === 0);
            });
        }

        if (backBtn) {
            backBtn.addEventListener('click', function () {
                showSection('theory');
            });
        }

        if (retryLessonBtn) {
            retryLessonBtn.addEventListener('click', function () {
                startPractice(true);
            });
        }

        if (retrySaveBtn) {
            retrySaveBtn.addEventListener('click', saveCompletion);
        }
    }

    document.addEventListener('DOMContentLoaded', initLessonRunner);
})();
