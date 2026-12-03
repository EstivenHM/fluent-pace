<?php

declare(strict_types=1);

namespace App\Services\Lessons;

interface LessonTemplateInterface
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    /**
     * Content kinds supported by this template (e.g. ['lesson'], ['checkpoint', 'placement']).
     *
     * @return array<int, string>
     */
    public function allowedKinds(): array;

    public function exerciseCount(): int;

    /**
     * Allowed exercise types and their [min, max] counts per lesson.
     * Supports explicit exercise type keys or '*' wildcard for any enabled type.
     *
     * @return array<string, array{0: int, 1: int}>
     */
    public function typeMix(): array;

    public function minDistinctTypes(): int;

    public function promptGuidance(): string;

    public function isEnabled(): bool;
}
