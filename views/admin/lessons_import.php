<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$oldValues = is_array($old ?? null) ? $old : [];
$availableLevels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
$availableKinds = is_array($allowedKinds ?? null) ? $allowedKinds : [
    'lesson' => ['label' => 'Lección', 'description' => 'Lección estándar del catálogo por nivel CEFR.'],
];
$availableTemplates = is_array($templates ?? null) ? $templates : [];
$selectedLevel = (string) ($oldValues['cefr_level'] ?? 'A1');
$selectedKind = (string) ($oldValues['lesson_kind'] ?? 'lesson');
if (!array_key_exists($selectedKind, $availableKinds)) {
    $selectedKind = 'lesson';
}
$isPublishedChecked = !array_key_exists('is_published', $oldValues) || !empty($oldValues['is_published']);
$levelContextMap = is_array($levelContext ?? null) ? $levelContext : [];
$levelContextJson = json_encode(
    $levelContextMap,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
$registryJsonOutput = is_string($exerciseRegistryJson ?? null) && $exerciseRegistryJson !== ''
    ? $exerciseRegistryJson
    : '{}';
?>
<div class="fp-stack" data-admin-importer data-cache-check-url="<?= View::e(View::url('/admin/lessons/cache-check')) ?>">
    <section class="fp-card fp-profile-header">
        <div>
            <span class="fp-badge fp-badge-accent">Escalabilidad sin cURL en servidor</span>
            <h1 class="fp-section-title" style="margin-top: 0.45rem; margin-bottom: 0.2rem;">
                Importar o Generar Lección
            </h1>
            <p class="fp-card-text">
                Genera lecciones directamente desde tu navegador con tu API Key gratuita (Gemini o Groq) o pega el JSON manualmente.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/admin/lessons')) ?>">
                &larr; Volver al catálogo
            </a>
        </div>
    </section>

    <section class="fp-card fp-stack" aria-labelledby="ai-gen-heading">
        <div>
            <h2 class="fp-section-title" id="ai-gen-heading" style="margin-bottom: 0.25rem;">
                1. Generador IA desde el Navegador (Opcional)
            </h2>
            <p class="fp-card-text">
                Tu API Key se guarda <strong>únicamente en el <code>localStorage</code> de este navegador</strong>. Nunca se envía al servidor PHP ni se almacena en MySQL.
            </p>
        </div>

        <div class="fp-grid fp-grid-2">
            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="ai-provider">Proveedor gratuito</label>
                <select class="fp-select" id="ai-provider" data-ai-provider>
                    <option value="gemini">Google Gemini API (Free Tier)</option>
                    <option value="groq">Groq API (Free Tier)</option>
                </select>
            </div>

            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="ai-api-key">Tu API Key gratuita</label>
                <div class="fp-actions" style="flex-wrap: nowrap;">
                    <input
                        class="fp-input"
                        type="password"
                        id="ai-api-key"
                        data-ai-key-input
                        placeholder="Pega tu clave aquí (solo local)"
                        autocomplete="off"
                    >
                    <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-ai-save-key>Guardar</button>
                    <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-ai-clear-key>Borrar</button>
                </div>
                <span class="fp-help-text" data-ai-key-status></span>
            </div>
        </div>

        <div class="fp-form-group" style="margin-bottom: 0;" data-groq-model-wrap hidden>
            <label class="fp-label" for="ai-groq-model">Modelo de Groq</label>
            <div class="fp-actions" style="flex-wrap: nowrap;">
                <select class="fp-select" id="ai-groq-model" data-groq-model>
                    <option value="openai/gpt-oss-120b">openai/gpt-oss-120b</option>
                </select>
                <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-groq-load-models>
                    Cargar modelos
                </button>
            </div>
            <span class="fp-help-text" data-groq-model-status>Se cargan dinámicamente desde la API de Groq con tu clave.</span>
        </div>

        <div class="fp-grid fp-grid-2" style="align-items: end;">
            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="ai-kind">Tipo de contenido</label>
                <select class="fp-select" id="ai-kind" data-ai-kind>
                    <?php foreach ($availableKinds as $kindKey => $kindMeta): ?>
                        <option value="<?= View::e((string) $kindKey) ?>" <?= $selectedKind === $kindKey ? 'selected' : '' ?>>
                            <?= View::e((string) ($kindMeta['label'] ?? $kindKey)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="fp-help-text" data-ai-kind-hint><?= View::e((string) ($availableKinds[$selectedKind]['description'] ?? '')) ?></span>
            </div>

            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="ai-template">Plantilla de ejercicios</label>
                <select class="fp-select" id="ai-template" data-ai-template>
                    <?php foreach ($availableTemplates as $tplKey => $tplObj): ?>
                        <option value="<?= View::e((string) $tplKey) ?>">
                            <?= View::e($tplObj->label()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="fp-help-text" data-ai-template-hint></span>
            </div>
        </div>

        <div class="fp-grid fp-grid-2" style="align-items: end;">
            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="ai-level">Nivel CEFR</label>
                <select class="fp-select" id="ai-level" data-ai-level>
                    <?php foreach ($availableLevels as $lvl): ?>
                        <option value="<?= View::e($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>>
                            <?= View::e($lvl) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="fp-help-text" data-ai-level-hint></span>
            </div>

            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="ai-topic">Título o tema deseado (opcional)</label>
                <input
                    class="fp-input"
                    type="text"
                    id="ai-topic"
                    data-ai-topic
                    placeholder="Déjalo vacío para generar una clase nueva automáticamente"
                >
                <span class="fp-help-text">Si escribes un título, validaremos que no exista antes de generar la clase.</span>
            </div>
        </div>

        <div class="fp-actions" style="align-items: center;">
            <button type="button" class="fp-btn fp-btn-primary" data-ai-generate>
                Generar lección automáticamente
            </button>
            <span class="fp-help-text" style="margin: 0;" data-ai-status></span>
        </div>
    </section>

    <section class="fp-card fp-stack" aria-labelledby="json-import-heading">
        <div>
            <h2 class="fp-section-title" id="json-import-heading" style="margin-bottom: 0.25rem;">
                2. Revisión, Vista Previa y Guardado en MySQL (o Pegado Manual)
            </h2>
            <p class="fp-card-text">
                Revisa los campos generados o pega un JSON válido manualmente y previsualízalo antes de confirmar.
            </p>
        </div>

        <form method="post" action="<?= View::e(View::url('/admin/lessons/import')) ?>" class="fp-stack" data-import-form>
            <?= Csrf::field() ?>
            <input type="hidden" name="cache_topic" value="<?= View::e($oldValues['cache_topic'] ?? '') ?>" data-cache-topic-input>

            <div class="fp-grid fp-grid-2">
                <div class="fp-form-group" style="margin-bottom: 0;">
                    <label class="fp-label" for="imp-kind">Tipo de contenido</label>
                    <select class="fp-select" id="imp-kind" name="lesson_kind" data-import-kind>
                        <?php foreach ($availableKinds as $kindKey => $kindMeta): ?>
                            <option value="<?= View::e((string) $kindKey) ?>" <?= $selectedKind === $kindKey ? 'selected' : '' ?>>
                                <?= View::e((string) ($kindMeta['label'] ?? $kindKey)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fp-form-group" style="margin-bottom: 0;">
                    <label class="fp-label" for="imp-template">Plantilla de ejercicios</label>
                    <select class="fp-select" id="imp-template" data-import-template>
                        <?php foreach ($availableTemplates as $tplKey => $tplObj): ?>
                            <option value="<?= View::e((string) $tplKey) ?>">
                                <?= View::e($tplObj->label()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="fp-grid fp-grid-3">
                <div class="fp-form-group" style="margin-bottom: 0;">
                    <label class="fp-label" for="imp-level">Nivel CEFR</label>
                    <select class="fp-select" id="imp-level" name="cefr_level" data-import-level>
                        <?php foreach ($availableLevels as $lvl): ?>
                            <option value="<?= View::e($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>>
                                <?= View::e($lvl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fp-form-group" style="margin-bottom: 0;">
                    <label class="fp-label" for="imp-order">Orden en el nivel</label>
                    <input
                        class="fp-input"
                        type="number"
                        id="imp-order"
                        name="sort_order"
                        min="1"
                        max="999"
                        value="<?= View::e((int) ($oldValues['sort_order'] ?? 1)) ?>"
                        required
                    >
                </div>

                <div class="fp-form-group" style="margin-bottom: 0; display: flex; align-items: end;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; cursor: pointer;">
                        <input type="checkbox" name="is_published" value="1" <?= $isPublishedChecked ? 'checked' : '' ?>>
                        Publicar inmediatamente
                    </label>
                </div>
            </div>

            <div class="fp-grid fp-grid-2">
                <div class="fp-form-group" style="margin-bottom: 0;">
                    <label class="fp-label" for="imp-title">Título de la lección</label>
                    <input
                        class="fp-input"
                        type="text"
                        id="imp-title"
                        name="title"
                        value="<?= View::e($oldValues['title'] ?? '') ?>"
                        minlength="3"
                        maxlength="150"
                        data-import-title
                        required
                    >
                </div>

                <div class="fp-form-group" style="margin-bottom: 0;">
                    <label class="fp-label" for="imp-slug">Slug (opcional; si existe se actualiza)</label>
                    <input
                        class="fp-input"
                        type="text"
                        id="imp-slug"
                        name="slug"
                        value="<?= View::e($oldValues['slug'] ?? '') ?>"
                        maxlength="120"
                        placeholder="ej. b1-modal-verbs-requests"
                        data-import-slug
                    >
                </div>
            </div>

            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="imp-summary">Resumen breve</label>
                <input
                    class="fp-input"
                    type="text"
                    id="imp-summary"
                    name="summary"
                    value="<?= View::e($oldValues['summary'] ?? '') ?>"
                    minlength="5"
                    maxlength="255"
                    data-import-summary
                    required
                >
            </div>

            <div class="fp-form-group" style="margin-bottom: 0;">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.45rem;">
                    <label class="fp-label" for="imp-json" style="margin: 0;" data-json-count-label>Contenido JSON (<code>theory</code> + exactamente 10 <code>exercises</code>)</label>
                    <div class="fp-actions" style="gap: 0.45rem;">
                        <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-load-sample>Cargar plantilla (10)</button>
                        <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-preview-json>Validar y previsualizar</button>
                    </div>
                </div>
                <textarea
                    class="fp-textarea fp-json-textarea"
                    id="imp-json"
                    name="content_json"
                    data-import-json
                    required
                ><?= View::e($oldValues['content_json'] ?? '') ?></textarea>
            </div>

            <div class="fp-preview-box" data-json-preview hidden></div>

            <div class="fp-actions">
                <button type="submit" class="fp-btn fp-btn-primary">Confirmar y guardar lección en MySQL</button>
            </div>
        </form>
    </section>
</div>

<script type="application/json" id="fp-admin-level-context"><?= $levelContextJson ?: '{}' ?></script>
<script type="application/json" id="fp-admin-exercise-registry"><?= $registryJsonOutput ?></script>
