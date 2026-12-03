<?php

declare(strict_types=1);

use App\Core\View;

$scenarios = is_array($scenarios ?? null) ? $scenarios : [];
$levels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
$defaultLevel = isset($defaultLevel) && is_string($defaultLevel) && in_array($defaultLevel, $levels, true)
    ? $defaultLevel
    : 'A2';
$firstScenarioId = isset($scenarios[0]['id']) ? (string) $scenarios[0]['id'] : 'restaurant';
$profileUrl = View::url('/profile');
?>
<style>
.fp-roleplay-layout {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.25rem;
}

.fp-roleplay-notice {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-streak);
    background-color: var(--fp-streak-soft);
    color: var(--fp-text);
}

.fp-roleplay-notice[hidden] {
    display: none;
}

.fp-roleplay-scenarios {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
}

.fp-scenario-btn {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.25rem;
    width: 100%;
    padding: 0.85rem 1rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface);
    color: var(--fp-text);
    text-align: left;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
}

.fp-scenario-btn:hover {
    border-color: var(--fp-primary);
    box-shadow: var(--fp-shadow-sm);
}

.fp-scenario-btn.is-active {
    border-color: var(--fp-primary);
    background-color: var(--fp-primary-soft);
}

.fp-scenario-title {
    font-weight: 700;
    font-size: 0.96rem;
    color: var(--fp-text);
}

.fp-scenario-sub {
    font-size: 0.82rem;
    color: var(--fp-text-muted);
    line-height: 1.35;
}

.fp-roleplay-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding-bottom: 0.85rem;
    border-bottom: 1px solid var(--fp-border);
}

.fp-roleplay-toolbar-group {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
}

.fp-roleplay-select {
    padding: 0.45rem 0.75rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface);
    color: var(--fp-text);
    font-size: 0.9rem;
    font-weight: 600;
}

.fp-roleplay-toggle {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.9rem;
    color: var(--fp-text);
    cursor: pointer;
    user-select: none;
}

.fp-roleplay-toggle input {
    accent-color: var(--fp-primary);
    width: 1rem;
    height: 1rem;
}

.fp-roleplay-chat {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    min-height: 300px;
    max-height: 480px;
    overflow-y: auto;
    padding: 1rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface-muted);
}

.fp-chat-row {
    display: flex;
    flex-direction: column;
    max-width: 85%;
    gap: 0.35rem;
}

.fp-chat-row.is-ai {
    align-self: flex-start;
}

.fp-chat-row.is-user {
    align-self: flex-end;
    align-items: flex-end;
}

.fp-chat-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--fp-text-muted);
}

.fp-chat-bubble {
    padding: 0.75rem 1rem;
    border-radius: var(--fp-radius);
    line-height: 1.5;
    font-size: 0.96rem;
    white-space: pre-wrap;
    word-break: break-word;
}

.fp-chat-row.is-ai .fp-chat-bubble {
    background-color: var(--fp-surface);
    color: var(--fp-text);
    border: 1px solid var(--fp-border);
    border-top-left-radius: 0.25rem;
}

.fp-chat-row.is-user .fp-chat-bubble {
    background-color: var(--fp-primary);
    color: #ffffff;
    border-top-right-radius: 0.25rem;
}

.fp-chat-tip {
    padding: 0.55rem 0.8rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-accent);
    background-color: var(--fp-accent-soft);
    color: var(--fp-text);
    font-size: 0.84rem;
    line-height: 1.4;
}

.fp-chat-listen-btn {
    padding: 0.2rem 0.55rem;
    font-size: 0.78rem;
    border-radius: 999px;
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface);
    color: var(--fp-text);
    cursor: pointer;
}

.fp-chat-listen-btn:hover {
    border-color: var(--fp-primary);
    color: var(--fp-primary);
}

.fp-roleplay-hints {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
}

.fp-hint-chip {
    padding: 0.35rem 0.7rem;
    border-radius: 999px;
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface);
    color: var(--fp-text);
    font-size: 0.82rem;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.fp-hint-chip:hover {
    border-color: var(--fp-primary);
    background-color: var(--fp-primary-soft);
}

.fp-roleplay-composer {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    align-items: stretch;
}

.fp-roleplay-input {
    flex: 1 1 240px;
    min-height: 2.75rem;
    padding: 0.65rem 0.9rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface);
    color: var(--fp-text);
    font-family: inherit;
    font-size: 0.96rem;
}

.fp-roleplay-mic-btn.is-listening {
    border-color: var(--fp-danger);
    background-color: var(--fp-danger-soft);
    color: var(--fp-danger);
}

.fp-roleplay-status {
    margin: 0;
    font-size: 0.85rem;
    color: var(--fp-text-muted);
    min-height: 1.25rem;
}

.fp-roleplay-status.is-error {
    color: var(--fp-danger);
}

@media (max-width: 640px) {
    .fp-chat-row {
        max-width: 94%;
    }
}
</style>

<div class="fp-stack fp-roleplay-layout" data-roleplay-root data-default-scenario="<?= View::e($firstScenarioId) ?>" data-default-level="<?= View::e($defaultLevel) ?>">
    <section class="fp-card">
        <h1 class="fp-section-title" style="margin: 0 0 0.35rem;">Conversación guiada (Roleplay con IA)</h1>
        <p class="fp-card-text" style="margin: 0;">
            Practica inglés en situaciones reales escribiendo o hablando por micrófono. La IA responde en personaje según tu nivel CEFR y te ofrece un consejo breve en español cuando detecta algo mejorable. Tu conversación permanece solo en tu navegador.
        </p>
    </section>

    <section class="fp-roleplay-notice" data-roleplay-key-notice hidden role="alert">
        <div>
            <strong>El acceso a IA no está disponible en este momento:</strong>
            <span>Recarga la página o contacta al administrador para habilitar el roleplay conversacional en tu cuenta.</span>
        </div>
        <a class="fp-btn fp-btn-primary" href="<?= View::e($profileUrl) ?>">Ir a mi Perfil</a>
    </section>

    <section class="fp-card fp-stack" style="gap: 1rem;">
        <div>
            <h2 class="fp-section-title" style="margin: 0 0 0.65rem; font-size: 1.05rem;">1. Elige un escenario</h2>
            <div class="fp-roleplay-scenarios" role="group" aria-label="Escenarios de conversación">
                <?php foreach ($scenarios as $index => $scenario): ?>
                    <?php
                    $scenarioId = (string) ($scenario['id'] ?? '');
                    $isFirst = $index === 0;
                    ?>
                    <button
                        type="button"
                        class="fp-scenario-btn<?= $isFirst ? ' is-active' : '' ?>"
                        data-roleplay-scenario="<?= View::e($scenarioId) ?>"
                        aria-pressed="<?= $isFirst ? 'true' : 'false' ?>"
                    >
                        <span class="fp-scenario-title"><?= View::e((string) ($scenario['title'] ?? '')) ?></span>
                        <span class="fp-scenario-sub"><?= View::e((string) ($scenario['subtitle'] ?? '')) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="fp-roleplay-toolbar">
            <div class="fp-roleplay-toolbar-group">
                <label for="fp-roleplay-level" style="font-size: 0.9rem; font-weight: 600;">Nivel CEFR:</label>
                <select id="fp-roleplay-level" class="fp-roleplay-select" data-roleplay-level aria-label="Seleccionar nivel CEFR">
                    <?php foreach ($levels as $levelCode): ?>
                        <option value="<?= View::e($levelCode) ?>"<?= $levelCode === $defaultLevel ? ' selected' : '' ?>>
                            <?= View::e($levelCode) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label class="fp-roleplay-toggle">
                    <input type="checkbox" data-roleplay-tts checked>
                    <span>Leer respuestas en voz alta (TTS)</span>
                </label>
            </div>

            <button type="button" class="fp-btn fp-btn-secondary" data-roleplay-reset>
                Reiniciar conversación
            </button>
        </div>

        <div
            class="fp-roleplay-chat"
            data-roleplay-transcript
            role="log"
            aria-live="polite"
            aria-label="Historial de la conversación"
        ></div>

        <div class="fp-roleplay-hints" data-roleplay-hints aria-label="Frases sugeridas para responder"></div>

        <form class="fp-roleplay-composer" data-roleplay-form>
            <label for="fp-roleplay-input" class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;">
                Tu respuesta en inglés
            </label>
            <input
                id="fp-roleplay-input"
                type="text"
                class="fp-roleplay-input"
                data-roleplay-input
                placeholder="Escribe tu respuesta en inglés o usa el micrófono..."
                autocomplete="off"
                maxlength="500"
            >
            <button
                type="button"
                class="fp-btn fp-btn-secondary fp-roleplay-mic-btn"
                data-roleplay-mic
                aria-pressed="false"
            >
                Hablar
            </button>
            <button type="submit" class="fp-btn fp-btn-primary" data-roleplay-send>
                Enviar
            </button>
        </form>

        <p class="fp-roleplay-status" data-roleplay-status aria-live="polite"></p>
    </section>
</div>

<script type="application/json" id="fp-roleplay-scenarios"><?= json_encode($scenarios, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
