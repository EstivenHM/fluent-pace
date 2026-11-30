<?php

declare(strict_types=1);
?>
<div class="fp-drawer-backdrop" data-dictionary-backdrop hidden></div>
<aside
    class="fp-drawer"
    data-dictionary-drawer
    role="dialog"
    aria-modal="true"
    aria-labelledby="fp-dict-title"
    hidden
>
    <div class="fp-drawer-header">
        <div>
            <span class="fp-badge fp-badge-accent">Free Dictionary API</span>
            <h2 class="fp-section-title" id="fp-dict-title" style="margin: 0.35rem 0 0;">Diccionario Inglés</h2>
        </div>
        <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-dictionary-close aria-label="Cerrar diccionario">
            Cerrar
        </button>
    </div>

    <form class="fp-dict-search" data-dictionary-form>
        <label class="fp-label" for="fp-dict-input" style="position: absolute; left: -9999px;">Palabra en inglés</label>
        <input
            class="fp-input"
            type="text"
            id="fp-dict-input"
            data-dictionary-input
            placeholder="Ej. schedule, achieve, commute..."
            autocomplete="off"
        >
        <button type="submit" class="fp-btn fp-btn-primary fp-btn-sm">Buscar</button>
    </form>

    <div class="fp-drawer-body" data-dictionary-body>
        <p class="fp-card-text">
            Toca cualquier palabra de vocabulario o escribe una palabra en inglés para ver su fonética IPA, audio y ejemplos.
        </p>
    </div>
</aside>
