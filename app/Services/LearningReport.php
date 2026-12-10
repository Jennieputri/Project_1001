<?php

namespace App\Services;

use App\Enums\RoomStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LearningReport
{
    const SCORE = 'lobby_players.score * 100.0 / game_rooms.question_count';

    const SCORE_RANGES = ['0-20' => [-1, 20], '21-40' => [20, 40], '41-60' => [40, 60], '61-80' => [60, 80], '81-100' => [80, 100]];

    public function build(CarbonImmutable $from, CarbonImmutable $until, ?int $templateId): array
    {
        $players = $this->playersOfFinishedRooms($from, $until, $templateId);
        $days = $this->dailyTotals($players);

        return [
            'summary' => $this->summary($days, $players),
            'trend' => $this->trend($days, $from, $until),
            'score_ranges' => $this->scoreRanges($players),
            'hardest_questions' => $this->hardestQuestions($players),
        ];
    }

    private function playersOfFinishedRooms(CarbonImmutable $from, CarbonImmutable $until, ?int $templateId): Builder
    {
        return DB::table('game_rooms')
            ->join('lobby_players', 'lobby_players.room_id', '=', 'game_rooms.id')
            ->where('game_rooms.status', RoomStatus::Completed->value)
            ->whereBetween('game_rooms.started_at', [$from, $until])
            ->when($templateId, fn (Builder $query) => $query->where('game_rooms.template_id', $templateId));
    }

    private function dailyTotals(Builder $players): Collection
    {
        return $players->clone()
            ->selectRaw('DATE(game_rooms.started_at) as day')
            ->selectRaw('COUNT(DISTINCT game_rooms.id) as sessions')
            ->selectRaw('COUNT(*) as participants')
            ->selectRaw('SUM('.self::SCORE.') as score_total')
            ->groupBy('day')
            ->get();
    }

    private function summary(Collection $days, Builder $players): array
    {
        return [
            'sessions' => (int) $days->sum('sessions'),
            'participants' => (int) $days->sum('participants'),
            'answers' => $players->clone()->join('lobby_answers', 'lobby_answers.participant_id', '=', 'lobby_players.id')->count(),
            'average_score' => $this->averageScore($days),
        ];
    }

    private function trend(Collection $days, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $unit = $this->periodUnit($from, $until);
        $daysByPeriod = $days->groupBy(fn (object $day): string => CarbonImmutable::parse($day->day)->startOf($unit)->toDateString());
        $periods = [];

        foreach (CarbonPeriodImmutable::create($from->startOf($unit), "1 {$unit}", $until) as $start)
        {
            $periodDays = $daysByPeriod->get($start->toDateString(), collect());
            $periods[] = [
                ...$this->periodLabels($unit, $start, $from, $until),
                'sessions' => (int) $periodDays->sum('sessions'),
                'participants' => (int) $periodDays->sum('participants'),
                'average_score' => $this->averageScore($periodDays),
            ];
        }

        return ['unit' => $unit, 'periods' => $periods];
    }

    private function periodUnit(CarbonImmutable $from, CarbonImmutable $until): string
    {
        $dayCount = $from->diffInDays($until);

        return match (true)
        {
            $dayCount <= config('quiz.report.daily_until_days') => 'day',
            $dayCount <= config('quiz.report.weekly_until_days') => 'week',
            default => 'month',
        };
    }

    private function periodLabels(string $unit, CarbonImmutable $start, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $firstDay = $start->max($from);
        $lastDay = $start->endOf($unit)->min($until);

        return match ($unit)
        {
            'day' => ['label' => $start->translatedFormat('j M'), 'full_label' => $start->translatedFormat('l, j F Y')],
            'week' => ['label' => $firstDay->translatedFormat('j M'), 'full_label' => $this->dateSpan($firstDay, $lastDay)],
            'month' => ['label' => $start->translatedFormat('M Y'), 'full_label' => $start->translatedFormat('F Y')],
        };
    }

    private function dateSpan(CarbonImmutable $firstDay, CarbonImmutable $lastDay): string
    {
        if ($firstDay->isSameDay($lastDay))
        {
            return $firstDay->translatedFormat('j F Y');
        }

        return $firstDay->translatedFormat('j M').' sampai '.$lastDay->translatedFormat('j M Y');
    }

    private function averageScore(Collection $days): ?int
    {
        $participants = $days->sum('participants');

        return $participants > 0 ? (int) round($days->sum('score_total') / $participants) : null;
    }

    private function scoreRanges(Builder $players): array
    {
        $query = $players->clone();

        foreach (array_values(self::SCORE_RANGES) as $index => [$above, $upTo])
        {
            $query->selectRaw(
                'COALESCE(SUM(CASE WHEN '.self::SCORE.' > ? AND '.self::SCORE." <= ? THEN 1 ELSE 0 END), 0) as range_{$index}",
                [$above, $upTo],
            );
        }

        $totals = array_values((array) $query->first());

        return array_map(
            fn (string $label, int|string $participants): array => ['label' => $label, 'participants' => (int) $participants],
            array_keys(self::SCORE_RANGES),
            $totals,
        );
    }

    private function hardestQuestions(Builder $players): Collection
    {
        return $players->clone()
            ->join('lobby_answers', 'lobby_answers.participant_id', '=', 'lobby_players.id')
            ->join('quiz_bank', 'quiz_bank.id', '=', 'lobby_answers.question_id')
            ->groupBy('quiz_bank.id', 'quiz_bank.question')
            ->select('quiz_bank.question')
            ->selectRaw('COUNT(*) as answered')
            ->selectRaw('SUM(lobby_answers.is_correct) as correct')
            ->selectRaw('SUM(lobby_answers.is_correct) * 100.0 / COUNT(*) as correct_percent')
            ->orderBy('correct_percent')
            ->orderByDesc('answered')
            ->limit(config('quiz.report.hardest_questions'))
            ->get()
            ->map(fn (object $row): array => [
                'question' => $row->question,
                'answered' => (int) $row->answered,
                'correct' => (int) $row->correct,
                'correct_percent' => (int) round((float) $row->correct_percent),
            ]);
    }
}
