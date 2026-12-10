<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\Player;
use App\Models\Question;
use App\Models\QuestionTemplate;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LearningReportTest extends TestCase
{
    use RefreshDatabase;

    private QuestionTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        $this->template = QuestionTemplate::factory()->has(Question::factory()->count(5), 'questions')->create();
        $this->actingAs(User::factory()->create());
        $this->withPageToken();
    }

    public function test_usage_and_learning_results_are_counted_per_period(): void
    {
        $this->finishedRoom('2026-12-01 09:00:00', [5, 2]);
        $this->finishedRoom('2026-12-01 14:00:00', [1]);
        $this->finishedRoom('2026-12-03 23:59:30', [4]);

        $this->getJson('/ajax/admin/report?from=2026-12-01&until=2026-12-03')
            ->assertOk()
            ->assertJsonPath('summary', ['sessions' => 3, 'participants' => 4, 'answers' => 20, 'average_score' => 60])
            ->assertJsonPath('trend.unit', 'day')
            ->assertJsonCount(3, 'trend.periods')
            ->assertJsonPath('trend.periods.0.sessions', 2)
            ->assertJsonPath('trend.periods.0.participants', 3)
            ->assertJsonPath('trend.periods.0.average_score', 53)
            ->assertJsonPath('trend.periods.1.participants', 0)
            ->assertJsonPath('trend.periods.1.average_score', null)
            ->assertJsonPath('trend.periods.2.average_score', 80)
            ->assertJsonPath('score_ranges.*.participants', [1, 1, 0, 1, 1]);
    }

    public function test_only_finished_rooms_in_the_period_and_template_count(): void
    {
        $this->finishedRoom('2026-12-02 09:00:00', [5]);
        $this->finishedRoom('2026-11-30 23:59:59', [5]);
        $this->finishedRoom('2026-12-02 09:00:00', [0], QuestionTemplate::factory()->has(Question::factory()->count(5), 'questions')->create());
        Player::factory()->for(Room::factory()->for($this->template, 'template')->create())->create();

        $this->getJson('/ajax/admin/report?from=2026-12-01&until=2026-12-31')->assertJsonPath('summary.participants', 2);
        $this->getJson("/ajax/admin/report?from=2026-12-01&until=2026-12-31&template_id={$this->template->id}")
            ->assertJsonPath('summary.participants', 1)
            ->assertJsonPath('summary.average_score', 100);
    }

    public function test_hardest_question_comes_first(): void
    {
        $this->finishedRoom('2026-12-02 09:00:00', [4, 3]);
        $hardest = $this->template->questions()->orderByDesc('id')->first();

        $this->getJson('/ajax/admin/report?from=2026-12-01&until=2026-12-31')
            ->assertJsonPath('hardest_questions.0', ['question' => $hardest->question, 'answered' => 2, 'correct' => 0, 'correct_percent' => 0])
            ->assertJsonPath('hardest_questions.1.correct_percent', 50);
    }

    public function test_period_unit_follows_its_length_and_empty_period_is_allowed(): void
    {
        $this->getJson('/ajax/admin/report?from=2026-09-13&until=2026-12-11')
            ->assertOk()
            ->assertJsonPath('trend.unit', 'week')
            ->assertJsonPath('trend.periods.0.full_label', '13 September 2026')
            ->assertJsonPath('trend.periods.1.full_label', '14 Sep sampai 20 Sep 2026')
            ->assertJsonPath('summary.average_score', null);
        $this->getJson('/ajax/admin/report?from=2025-12-12&until=2026-12-11')
            ->assertOk()
            ->assertJsonPath('trend.unit', 'month')
            ->assertJsonCount(13, 'trend.periods');
        $this->get('/admin/report')->assertOk()->assertSee('Hasil belajar');
    }

    #[DataProvider('invalidPeriods')]
    public function test_invalid_period_is_rejected(string $query): void
    {
        $this->getJson("/ajax/admin/report?{$query}")->assertUnprocessable();
    }

    public static function invalidPeriods(): array
    {
        return [
            'missing' => [''],
            'reversed' => ['from=2026-12-11&until=2026-12-01'],
            'too long' => ['from=2020-01-01&until=2026-12-01'],
            'not a date' => ["from=2026-12-01'+OR+1=1&until=2026-12-11"],
            'array' => ['from[]=2026-12-01&until[]=2026-12-11'],
            'unknown template' => ['from=2026-12-01&until=2026-12-11&template_id=999'],
        ];
    }

    public function test_guests_cannot_read_the_report(): void
    {
        auth()->logout();

        $this->getJson('/ajax/admin/report?from=2026-12-01&until=2026-12-11')->assertUnauthorized();
        $this->get('/admin/report')->assertRedirect();
    }

    private function finishedRoom(string $startedAt, array $correctCounts, ?QuestionTemplate $template = null): void
    {
        $template ??= $this->template;
        $room = Room::factory()->for($template, 'template')->create([
            'status' => RoomStatus::Completed,
            'started_at' => $startedAt,
            'finished_at' => $startedAt,
        ]);

        foreach ($correctCounts as $correctCount)
        {
            $player = Player::factory()->for($room)->create(['score' => $correctCount, 'finished' => true]);

            foreach ($template->questions()->orderBy('id')->get() as $index => $question)
            {
                $player->answers()->create([
                    'question_id' => $question->id,
                    'selected_option' => 'A',
                    'is_correct' => $index < $correctCount,
                    'points_awarded' => 0,
                    'response_ms' => 1000,
                ]);
            }
        }
    }
}
