<?php

declare(strict_types=1);

namespace App\Services\Widgets;

interface WidgetProviderInterface
{
    public function key(): string;

    /**
     * Target slot: 'dashboard' | 'profile'.
     */
    public function slot(): string;

    /**
     * Feature flag key, or null if always enabled.
     */
    public function flag(): ?string;

    /**
     * @return array<string, mixed>
     */
    public function data(int $userId): array;

    /**
     * Optional CSS asset relative to assets/, e.g. 'css/widgets/goals.css'.
     */
    public function cssAsset(): ?string;
}
