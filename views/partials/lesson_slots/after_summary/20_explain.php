<?php

declare(strict_types=1);

use App\Core\AiAccess;
use App\Core\Feature;

if (!Feature::enabled('ai_explain_again') || !AiAccess::canCurrentUserUseAi()) {
    return;
}
?>
<section
    class="fp-card fp-stack"
    data-ai-explain-slot
    hidden
    aria-live="polite"
    style="border-left: 4px solid var(--fp-accent);"
>
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <span class="fp-badge fp-badge-accent">Tutor IA</span>
            <h2 class="fp-section-title" style="margin: 0; font-size: 1.05rem;">
                Otra forma de verlo
            </h2>
        </div>
        <button
            type="button"
            class="fp-btn fp-btn-secondary fp-btn-sm"
            data-ai-explain-close
            aria-label="Cerrar explicación alternativa"
        >
            Cerrar
        </button>
    </div>

    <div class="fp-stack" data-ai-explain-body style="gap: 0.65rem;"></div>

    <p class="fp-help-text" style="margin: 0;">
        Explicación alternativa generada con IA para ayudarte a reforzar este tema.
    </p>
</section>
