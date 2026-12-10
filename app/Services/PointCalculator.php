<?php

namespace App\Services;

class PointCalculator
{
    public function award(bool $isCorrect, int $responseMs, int $limitMs, int $streak): int
    {
        if (! $isCorrect)
        {
            return 0;
        }

        $rules = config('quiz.points');
        $remainingShare = max(0, $limitMs - $responseMs) / $limitMs;
        $speedBonus = (int) round($rules['speed_bonus'] * $remainingShare);
        $streakBonus = min($rules['streak_maximum'], $rules['streak_step'] * max(0, $streak - 1));

        return $rules['correct_base'] + $speedBonus + $streakBonus;
    }
}
