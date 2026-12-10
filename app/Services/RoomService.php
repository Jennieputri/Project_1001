<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Exceptions\QuizRuleViolation;
use App\Models\QuestionTemplate;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

class RoomService
{
    public function open(QuestionTemplate $template, string $title, int $questionCount, int $secondsPerQuestion): Room
    {
        $this->ensureEnoughQuestions($template, $questionCount);

        return $template->rooms()->create([
            'room_code' => $this->generateUnusedCode(),
            'title' => $title,
            'question_count' => $questionCount,
            'seconds_per_question' => $secondsPerQuestion,
        ]);
    }

    public function start(Room $room): void
    {
        DB::transaction(function () use ($room): void
        {
            $lockedRoom = Room::lockForUpdate()->findOrFail($room->id);

            if (! $lockedRoom->isWaiting())
            {
                throw new QuizRuleViolation('Room ini sudah dimulai atau selesai.');
            }

            if (! $lockedRoom->players()->exists())
            {
                throw new QuizRuleViolation('Belum ada peserta di room ini.');
            }

            $this->ensureEnoughQuestions($lockedRoom->template, $lockedRoom->question_count);
            $this->freezeQuestions($lockedRoom);

            $lockedRoom->update([
                'status' => RoomStatus::Started,
                'started_at' => now(),
            ]);
        });
    }

    public function finish(Room $room): void
    {
        $wasFinished = Room::whereKey($room->id)
            ->where('status', RoomStatus::Started)
            ->update(['status' => RoomStatus::Completed, 'finished_at' => now()]);

        if (! $wasFinished)
        {
            throw new QuizRuleViolation('Room ini tidak sedang berlangsung.');
        }
    }

    public function finishWhenEveryoneIsDone(Room $room): void
    {
        Room::whereKey($room->id)
            ->where('status', RoomStatus::Started)
            ->whereDoesntHave('players', fn ($players) => $players->where('finished', false))
            ->update(['status' => RoomStatus::Completed, 'finished_at' => now()]);
    }

    public function delete(Room $room): void
    {
        DB::transaction(function () use ($room): void
        {
            $lockedRoom = Room::lockForUpdate()->findOrFail($room->id);

            if ($lockedRoom->isStarted())
            {
                throw new QuizRuleViolation('Selesaikan kuis dulu sebelum menghapus room.');
            }

            $lockedRoom->players()->delete();
            $lockedRoom->delete();
        });
    }

    private function freezeQuestions(Room $room): void
    {
        $questionIds = $room->template->questions()->inRandomOrder()->limit($room->question_count)->pluck('id');

        $room->questions()->sync(
            $questionIds->mapWithKeys(fn (int $questionId, int $index): array => [
                $questionId => ['position' => $index + 1],
            ])
        );
    }

    private function ensureEnoughQuestions(QuestionTemplate $template, int $questionCount): void
    {
        $available = $template->questions()->count();

        if ($available < $questionCount)
        {
            throw new QuizRuleViolation("Template \"{$template->name}\" berisi {$available} soal, room ini butuh {$questionCount}.");
        }
    }

    private function generateUnusedCode(): string
    {
        do
        {
            $code = (string) random_int(100000, 999999);
        }
        while (Room::where('room_code', $code)->exists());

        return $code;
    }
}
