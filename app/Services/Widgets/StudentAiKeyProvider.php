<?php

declare(strict_types=1);

namespace App\Services\Widgets;

final class StudentAiKeyProvider implements WidgetProviderInterface
{
    public function key(): string
    {
        return 'student_ai_key';
    }

    public function slot(): string
    {
        return 'profile';
    }

    public function flag(): ?string
    {
        return 'student_ai';
    }

    /**
     * @return array{enabled: bool}
     */
    public function data(int $userId): array
    {
        return [
            'enabled' => true,
        ];
    }

    public function cssAsset(): ?string
    {
        return null;
    }
}
