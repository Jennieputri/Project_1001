<?php

namespace App\Services;

use App\Exceptions\QuizRuleViolation;
use App\Models\Answer;
use App\Models\Player;
use App\Models\Question;
use App\Models\Room;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlayService
{
    public function __construct(
        private RoomService $rooms,
        private PointCalculator $points,
    ) {}

    public function join(Room $room, string $name): Player
    {
        return DB::transaction(function () use ($room, $name): Player
        {
            $lockedRoom = Room::lockForUpdate()->findOrFail($room->id);

            if (! $lockedRoom->isWaiting())
            {
                throw new QuizRuleViolation('Room ini sudah dimulai atau selesai. Minta kode room yang masih menunggu.');
            }

            if ($lockedRoom->players()->count() >= config('quiz.maximum_players'))
            {
                throw new QuizRuleViolation('Room ini sudah penuh.');
            }

            try
            {
                return $lockedRoom->players()->create([
                    'participant_name' => $name,
                    'participant_token' => bin2hex(random_bytes(32)),
                ]);
            }
            catch (UniqueConstraintViolationException)
            {
                throw new QuizRuleViolation('Nama itu sudah dipakai di room ini. Tambahkan inisial atau unit kerjamu.');
            }
        });
    }

    public function serveQuestion(Player $player): array
    {
        $payload = DB::transaction(function () use ($player): array
        {
            $lockedPlayer = $this->lockPlayer($player);
            $room = $lockedPlayer->room;

            if ($room->isWaiting())
            {
                return ['status' => 'waiting'];
            }

            if ($lockedPlayer->finished || $room->isCompleted())
            {
                return ['status' => 'finished'];
            }

            $questionIds = $this->questionOrder($lockedPlayer);
            $this->closeOverdueQuestion($lockedPlayer, $questionIds);
            $position = $lockedPlayer->answers()->count();

            if ($position >= $questionIds->count())
            {
                $lockedPlayer->update(['finished' => true, 'question_started_ms' => null]);

                return ['status' => 'finished'];
            }

            if ($lockedPlayer->question_started_ms === null)
            {
                $lockedPlayer->update(['question_started_ms' => $this->nowInMilliseconds()]);
            }

            return $this->presentQuestion($lockedPlayer, $questionIds, $position);
        });

        if ($payload['status'] === 'finished')
        {
            $this->rooms->finishWhenEveryoneIsDone($player->room);
        }

        return $payload;
    }

    public function answer(Player $player, int $position, ?string $selectedOption): array
    {
        $result = DB::transaction(function () use ($player, $position, $selectedOption): array
        {
            $lockedPlayer = $this->lockPlayer($player);

            if (! $lockedPlayer->room->isStarted())
            {
                throw new QuizRuleViolation('Kuis sudah ditutup oleh admin.');
            }

            $questionIds = $this->questionOrder($lockedPlayer);
            $currentPosition = $lockedPlayer->answers()->count();

            if ($lockedPlayer->question_started_ms === null || $position !== $currentPosition + 1)
            {
                throw new QuizRuleViolation('Soal ini sudah dijawab.');
            }

            $question = Question::withTrashed()->findOrFail($questionIds[$currentPosition]);
            $answer = $this->recordAnswer($lockedPlayer, $question, $selectedOption);
            $isLast = $position === $questionIds->count();

            if ($isLast)
            {
                $lockedPlayer->update(['finished' => true]);
            }

            return [
                'is_correct' => $answer->is_correct,
                'timed_out' => $answer->selected_option === null,
                'correct_option' => $question->correct_option,
                'explanation' => $question->explanation,
                'points_awarded' => $answer->points_awarded,
                'points' => $lockedPlayer->points,
                'streak' => $lockedPlayer->current_streak,
                'is_last' => $isLast,
                'standing' => $this->standing($lockedPlayer),
            ];
        });

        if ($result['is_last'])
        {
            $this->rooms->finishWhenEveryoneIsDone($player->room);
        }

        return $result;
    }

    public function standing(Player $player): array
    {
        $playersAhead = Player::where('room_id', $player->room_id)
            ->where('points', '>', $player->points)
            ->count();

        return [
            'rank' => $playersAhead + 1,
            'player_count' => Player::where('room_id', $player->room_id)->count(),
        ];
    }

    private function lockPlayer(Player $player): Player
    {
        return Player::with('room')->lockForUpdate()->findOrFail($player->id);
    }

    private function questionOrder(Player $player): Collection
    {
        return DB::table('room_questions')
            ->where('room_id', $player->room_id)
            ->pluck('question_id')
            ->sortBy(fn (int $questionId): string => hash('xxh3', $player->participant_token.$questionId))
            ->values();
    }

    private function closeOverdueQuestion(Player $player, Collection $questionIds): void
    {
        if ($player->question_started_ms === null || ! $this->isLate($player, $this->elapsedMilliseconds($player)))
        {
            return;
        }

        $currentPosition = $player->answers()->count();
        $this->recordAnswer($player, Question::withTrashed()->findOrFail($questionIds[$currentPosition]), null);
    }

    private function recordAnswer(Player $player, Question $question, ?string $selectedOption): Answer
    {
        $limitMs = $player->room->seconds_per_question * 1000;
        $elapsedMs = $this->elapsedMilliseconds($player);
        $acceptedOption = $this->isLate($player, $elapsedMs) ? null : $selectedOption;
        $responseMs = min($elapsedMs, $limitMs);
        $isCorrect = $acceptedOption === $question->correct_option;
        $streak = $isCorrect ? $player->current_streak + 1 : 0;
        $awarded = $this->points->award($isCorrect, $responseMs, $limitMs, $streak);

        $answer = $player->answers()->create([
            'question_id' => $question->id,
            'selected_option' => $acceptedOption,
            'is_correct' => $isCorrect,
            'points_awarded' => $awarded,
            'response_ms' => $responseMs,
        ]);

        $player->update([
            'score' => $player->score + (int) $isCorrect,
            'points' => $player->points + $awarded,
            'current_streak' => $streak,
            'best_streak' => max($player->best_streak, $streak),
            'question_started_ms' => null,
        ]);

        return $answer;
    }

    private function presentQuestion(Player $player, Collection $questionIds, int $position): array
    {
        $question = Question::withTrashed()->findOrFail($questionIds[$position]);
        $limitMs = $player->room->seconds_per_question * 1000;

        return [
            'status' => 'question',
            'position' => $position + 1,
            'total' => $questionIds->count(),
            'question' => $question->question,
            'options' => $question->options(),
            'limit_ms' => $limitMs,
            'remaining_ms' => max(0, $limitMs - $this->elapsedMilliseconds($player)),
            'points' => $player->points,
            'streak' => $player->current_streak,
            'history' => $player->answers()->orderBy('id')->pluck('is_correct'),
            'standing' => $this->standing($player),
        ];
    }

    private function isLate(Player $player, int $elapsedMs): bool
    {
        return $elapsedMs > $player->room->seconds_per_question * 1000 + config('quiz.late_answer_grace_ms');
    }

    private function elapsedMilliseconds(Player $player): int
    {
        return max(0, $this->nowInMilliseconds() - $player->question_started_ms);
    }

    private function nowInMilliseconds(): int
    {
        return (int) now()->getTimestampMs();
    }
}
