<?php

declare(strict_types=1);

namespace App\Services\Srs;

use DateInterval;
use DateTimeImmutable;

final class Sm2Scheduler
{
    public const DEFAULT_EASE_FACTOR = 2.50;
    public const MIN_EASE_FACTOR = 1.30;
    public const MAX_INTERVAL_DAYS = 3650;

    /** @var array<string, int> */
    public const RATING_QUALITY_MAP = [
        'again' => 1,
        'hard' => 3,
        'good' => 4,
        'easy' => 5,
    ];

    /**
     * Maps a button rating ('again'|'hard'|'good'|'easy') or numeric quality (1..5) to SM-2 quality.
     */
    public static function resolveQuality(mixed $rating): ?int
    {
        if (is_int($rating)) {
            return ($rating >= 1 && $rating <= 5) ? $rating : null;
        }

        if (is_string($rating)) {
            $normalized = strtolower(trim($rating));
            if ($normalized === '') {
                return null;
            }
            if (isset(self::RATING_QUALITY_MAP[$normalized])) {
                return self::RATING_QUALITY_MAP[$normalized];
            }
            if (ctype_digit($normalized)) {
                $numeric = (int) $normalized;
                return ($numeric >= 1 && $numeric <= 5) ? $numeric : null;
            }
        }

        return null;
    }

    /**
     * Pure deterministic SM-2 spaced repetition calculation.
     *
     * @return array{ease_factor: float, interval_days: int, next_review_at: string, status: string}
     */
    public function schedule(
        int $quality,
        float $easeFactor,
        int $intervalDays,
        int $repetitions,
        ?string $today = null
    ): array {
        $q = max(1, min(5, $quality));
        $ef = $easeFactor > 0.0 ? max(self::MIN_EASE_FACTOR, $easeFactor) : self::DEFAULT_EASE_FACTOR;
        $prevInterval = max(0, $intervalDays);
        $reps = max(0, $repetitions);

        // Standard SM-2 ease factor update
        $delta = 0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02);
        $newEase = round(max(self::MIN_EASE_FACTOR, $ef + $delta), 2);

        if ($q < 3) {
            // Lapse ("again"): reset interval to 1 day
            $newInterval = 1;
            $status = 'review_later';
        } else {
            if ($reps === 0) {
                $newInterval = $q === 5 ? 4 : 1;
            } elseif ($reps === 1) {
                if ($q === 3) {
                    $newInterval = 4;
                } elseif ($q === 5) {
                    $newInterval = 8;
                } else {
                    $newInterval = 6;
                }
            } else {
                $base = max(1, $prevInterval);
                if ($q === 3) {
                    $newInterval = max(1, (int) round($base * 1.2));
                } elseif ($q === 5) {
                    $goodInterval = max(1, (int) round($base * $newEase));
                    $newInterval = max($goodInterval + 1, (int) round($goodInterval * 1.3));
                } else {
                    $newInterval = max(1, (int) round($base * $newEase));
                }
            }

            $newInterval = min(self::MAX_INTERVAL_DAYS, max(1, $newInterval));
            $status = ($newInterval >= 6 || $q === 5) ? 'mastered' : 'review_later';
        }

        $baseDate = $this->parseDate($today);
        $nextReviewAt = $baseDate->add(new DateInterval('P' . $newInterval . 'D'))->format('Y-m-d');

        return [
            'ease_factor' => $newEase,
            'interval_days' => $newInterval,
            'next_review_at' => $nextReviewAt,
            'status' => $status,
        ];
    }

    /**
     * Computes interval previews in days for all 4 SRS buttons.
     *
     * @return array{again: int, hard: int, good: int, easy: int}
     */
    public function previewIntervals(
        float $easeFactor,
        int $intervalDays,
        int $repetitions,
        ?string $today = null
    ): array {
        $previews = [];
        foreach (self::RATING_QUALITY_MAP as $rating => $quality) {
            $scheduled = $this->schedule($quality, $easeFactor, $intervalDays, $repetitions, $today);
            $previews[$rating] = $scheduled['interval_days'];
        }

        return $previews;
    }

    private function parseDate(?string $today): DateTimeImmutable
    {
        if (is_string($today) && trim($today) !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', trim($today));
            if ($parsed instanceof DateTimeImmutable) {
                return $parsed;
            }
        }

        return new DateTimeImmutable('today');
    }
}
