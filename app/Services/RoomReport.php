<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Player;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoomReport
{
    public function rankedPlayers(Room $room): Collection
    {
        $rank = 0;
        $previousPoints = null;

        return $this->rankingQuery($room)
            ->get()
            ->map(function (Player $player, int $index) use (&$rank, &$previousPoints): array
            {
                if ($player->points !== $previousPoints)
                {
                    $rank = $index + 1;
                    $previousPoints = $player->points;
                }

                return [
                    'key' => substr(hash('xxh3', $player->participant_token), 0, 12),
                    'rank' => $rank,
                    'name' => $player->participant_name,
                    'points' => $player->points,
                    'correct' => $player->score,
                    'answered' => (int) $player->answers_count,
                    'average_ms' => (int) round((float) $player->answers_avg_response_ms),
                    'best_streak' => $player->best_streak,
                    'finished' => $player->finished,
                ];
            });
    }

    public function questionStats(Room $room): Collection
    {
        $roomAnswers = DB::table('lobby_answers')
            ->join('lobby_players', 'lobby_players.id', '=', 'lobby_answers.participant_id')
            ->where('lobby_players.room_id', $room->id)
            ->select('lobby_answers.question_id', 'lobby_answers.selected_option', 'lobby_answers.is_correct', 'lobby_answers.response_ms');

        return DB::table('room_questions')
            ->join('quiz_bank', 'quiz_bank.id', '=', 'room_questions.question_id')
            ->leftJoinSub($roomAnswers, 'room_answers', 'room_answers.question_id', '=', 'room_questions.question_id')
            ->where('room_questions.room_id', $room->id)
            ->groupBy('room_questions.position', 'quiz_bank.id', 'quiz_bank.question', 'quiz_bank.correct_option')
            ->orderBy('room_questions.position')
            ->select('room_questions.position', 'quiz_bank.question', 'quiz_bank.correct_option')
            ->selectRaw('COUNT(room_answers.question_id) as answered')
            ->selectRaw('COALESCE(SUM(room_answers.is_correct), 0) as correct')
            ->selectRaw("COALESCE(SUM(room_answers.selected_option = 'A'), 0) as chose_a")
            ->selectRaw("COALESCE(SUM(room_answers.selected_option = 'B'), 0) as chose_b")
            ->selectRaw("COALESCE(SUM(room_answers.selected_option = 'C'), 0) as chose_c")
            ->selectRaw("COALESCE(SUM(room_answers.selected_option = 'D'), 0) as chose_d")
            ->selectRaw('COALESCE(AVG(room_answers.response_ms), 0) as average_ms')
            ->get()
            ->map(fn (object $row): array => [
                'position' => (int) $row->position,
                'question' => $row->question,
                'correct_option' => $row->correct_option,
                'answered' => (int) $row->answered,
                'correct' => (int) $row->correct,
                'choices' => [
                    'A' => (int) $row->chose_a,
                    'B' => (int) $row->chose_b,
                    'C' => (int) $row->chose_c,
                    'D' => (int) $row->chose_d,
                ],
                'average_ms' => (int) round((float) $row->average_ms),
            ]);
    }

    public function summary(Collection $rankedPlayers): array
    {
        $answered = $rankedPlayers->sum('answered');
        $correct = $rankedPlayers->sum('correct');

        return [
            'player_count' => $rankedPlayers->count(),
            'finished_count' => $rankedPlayers->where('finished', true)->count(),
            'answered_count' => $answered,
            'accuracy' => $answered > 0 ? (int) round($correct / $answered * 100) : 0,
        ];
    }

    public function review(Player $player): Collection
    {
        return $player->answers()
            ->with('question:id,question,option_a,option_b,option_c,option_d,correct_option,explanation')
            ->orderBy('id')
            ->get()
            ->map(fn (Answer $answer): array => [
                'question' => $answer->question->question,
                'selected_option' => $answer->selected_option,
                'selected_text' => $answer->question->options()[$answer->selected_option] ?? null,
                'correct_option' => $answer->question->correct_option,
                'correct_text' => $answer->question->options()[$answer->question->correct_option],
                'explanation' => $answer->question->explanation,
                'is_correct' => $answer->is_correct,
                'points' => $answer->points_awarded,
                'response_ms' => $answer->response_ms,
            ]);
    }

    private function rankingQuery(Room $room): Builder
    {
        return Player::where('room_id', $room->id)
            ->select(['id', 'participant_token', 'participant_name', 'score', 'points', 'best_streak', 'finished'])
            ->withCount('answers')
            ->withAvg('answers', 'response_ms')
            ->orderByDesc('points')
            ->orderByDesc('score')
            ->orderBy('id');
    }
}
