<?php

declare(strict_types=1);

namespace App\Services\Exercises;

interface ExerciseTypeInterface
{
    /**
     * Unique machine key used in content_json (e.g. 'multiple_choice').
     */
    public function key(): string;

    /**
     * Human-readable Spanish label for UI and admin preview.
     */
    public function label(): string;

    /**
     * Primary language skill: grammar|vocabulary|listening|speaking|reading|writing.
     */
    public function skill(): string;

    /**
     * Validate a single exercise item at 1-based $position.
     *
     * @param array<string, mixed> $exercise
     * @return array{ok: bool, error: ?string}
     */
    public function validate(array $exercise, int $position): array;

    /**
     * Single-line JSON schema example for the AI lesson prompt.
     */
    public function promptSchema(): string;

    /**
     * Concise generation rules for the AI prompt.
     */
    public function promptRules(): string;

    /**
     * Valid sample exercise matching this type's schema.
     *
     * @return array<string, mixed>
     */
    public function sample(): array;

    /**
     * Relative JS asset path under assets/ (e.g. 'js/engine/multipleChoice.js').
     */
    public function jsAsset(): string;

    /**
     * Optional relative CSS asset path under assets/ (e.g. 'css/exercises/dictation.css').
     */
    public function cssAsset(): ?string;

    /**
     * Whether this exercise type is currently enabled (e.g. via feature flags).
     */
    public function isEnabled(): bool;
}
