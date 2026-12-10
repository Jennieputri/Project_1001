<?php

namespace Tests\Unit;

use App\Services\PointCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PointCalculatorTest extends TestCase
{
    #[DataProvider('scenarios')]
    public function test_points_follow_speed_and_streak(bool $isCorrect, int $responseMs, int $streak, int $expected): void
    {
        $this->assertSame($expected, (new PointCalculator)->award($isCorrect, $responseMs, 30000, $streak));
    }

    public static function scenarios(): array
    {
        return [
            'wrong' => [false, 0, 0, 0],
            'instant' => [true, 0, 1, 1000],
            'halfway' => [true, 15000, 1, 750],
            'at the limit' => [true, 30000, 1, 500],
            'after the limit' => [true, 31000, 1, 500],
            'streak of three' => [true, 30000, 3, 600],
            'streak is capped' => [true, 30000, 20, 750],
        ];
    }
}
