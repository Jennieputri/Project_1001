<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\Player;
use App\Models\Question;
use App\Models\QuestionTemplate;
use App\Models\Room;
use App\Services\RoomReport;
use App\Services\RoomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizPlayTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private Player $player;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        $template = QuestionTemplate::factory()->has(Question::factory()->count(6)->state(['correct_option' => 'B']), 'questions')->create();
        $this->room = Room::factory()->for($template, 'template')->create();
        $this->player = Player::factory()->for($this->room)->create();
    }

    public function test_participant_joins_with_room_code(): void
    {
        $this->withPageToken()
            ->postJson('/ajax/join', ['code' => $this->room->room_code, 'name' => '  Rani   Putri '])
            ->assertCreated()
            ->assertJsonPath('redirect', route('player.lobby'));

        $this->assertDatabaseHas('lobby_players', ['participant_name' => 'Rani Putri', 'room_id' => $this->room->id]);
    }

    public function test_join_rejects_unknown_code_duplicate_name_markup_and_started_room(): void
    {
        $this->withPageToken()->postJson('/ajax/join', ['code' => '000000', 'name' => 'Rani'])->assertUnprocessable();
        $this->withPageToken()->postJson('/ajax/join', ['code' => $this->room->room_code, 'name' => '<script>x</script>'])->assertUnprocessable();
        $this->withPageToken()->postJson('/ajax/join', ['code' => $this->room->room_code, 'name' => $this->player->participant_name])->assertConflict();

        $this->startRoom();
        $this->withPageToken()->postJson('/ajax/join', ['code' => $this->room->room_code, 'name' => 'Rani'])->assertConflict();
    }

    public function test_question_never_reveals_the_correct_option(): void
    {
        $this->startRoom();
        $response = $this->askQuestion()->assertOk()->assertJsonPath('position', 1);

        $this->assertStringNotContainsString('correct', $response->getContent());
    }

    public function test_fast_correct_answer_scores_base_plus_speed(): void
    {
        $this->startRoom();
        $this->askQuestion();
        $this->travel(15)->seconds();

        $this->sendAnswer(1, 'B')
            ->assertOk()
            ->assertJson(['is_correct' => true, 'points_awarded' => 750, 'streak' => 1, 'correct_option' => 'B']);
    }

    public function test_answer_cannot_be_changed_after_the_key_is_revealed(): void
    {
        $this->startRoom();
        $this->askQuestion();
        $this->sendAnswer(1, 'A')->assertJson(['is_correct' => false, 'correct_option' => 'B']);

        $this->sendAnswer(1, 'B')->assertConflict();
        $this->assertSame(0, $this->player->refresh()->points);
    }

    public function test_cannot_answer_a_question_that_was_not_served(): void
    {
        $this->startRoom();
        $this->sendAnswer(1, 'B')->assertConflict();
        $this->askQuestion();
        $this->sendAnswer(4, 'B')->assertConflict();
    }

    public function test_late_answer_counts_as_timeout_even_when_correct(): void
    {
        $this->startRoom();
        $this->askQuestion();
        $this->travel(32)->seconds();

        $this->sendAnswer(1, 'B')->assertJson(['is_correct' => false, 'timed_out' => true, 'points_awarded' => 0]);
    }

    public function test_reloading_does_not_restart_the_timer(): void
    {
        $this->startRoom();
        $this->askQuestion()->assertJsonPath('remaining_ms', 30000);
        $this->travel(10)->seconds();
        $this->askQuestion()->assertJsonPath('position', 1)->assertJsonPath('remaining_ms', 20000);
        $this->travel(40)->seconds();
        $this->askQuestion()->assertJsonPath('position', 2)->assertJsonPath('history', [false]);
    }

    public function test_room_completes_when_the_last_participant_finishes(): void
    {
        $this->startRoom();

        foreach (range(1, 5) as $position)
        {
            $this->askQuestion();
            $this->sendAnswer($position, 'B')->assertJson(['streak' => $position, 'is_last' => $position === 5]);
        }

        $this->assertSame(RoomStatus::Completed, $this->room->refresh()->status);
        $this->askQuestion()->assertJson(['status' => 'finished']);
        $this->assertSame(5500, $this->player->refresh()->points);
        $this->withSession(['player_token' => $this->player->participant_token])->get('/play')->assertRedirect('/result');
    }

    public function test_admin_closing_the_room_stops_answers(): void
    {
        $this->startRoom();
        $this->askQuestion();
        app(RoomService::class)->finish($this->room);

        $this->sendAnswer(1, 'B')->assertConflict();
        $this->askQuestion()->assertJson(['status' => 'finished']);
    }

    public function test_question_stats_only_count_this_room_and_keep_every_question(): void
    {
        $this->startRoom();
        $otherRoom = Room::factory()->for($this->room->template, 'template')->create();
        $otherPlayer = Player::factory()->for($otherRoom)->create();
        app(RoomService::class)->start($otherRoom);

        $this->actingAsPlayer($otherPlayer)->postJson('/ajax/question');
        $this->actingAsPlayer($otherPlayer)->postJson('/ajax/answer', ['position' => 1, 'option' => 'A'])->assertOk();

        $stats = app(RoomReport::class)->questionStats($this->room);
        $this->assertCount(5, $stats);
        $this->assertSame(0, $stats->sum('answered'));
        $this->assertSame([1, 2, 3, 4, 5], $stats->pluck('position')->all());
    }

    public function test_archiving_a_question_keeps_running_room_intact(): void
    {
        $this->startRoom();
        Question::query()->get()->each->delete();

        $this->askQuestion()->assertOk()->assertJsonPath('total', 5);
    }

    private function startRoom(): void
    {
        app(RoomService::class)->start($this->room);
        $this->room->refresh();
    }

    private function askQuestion()
    {
        return $this->actingAsPlayer($this->player)->postJson('/ajax/question');
    }

    private function sendAnswer(int $position, ?string $option)
    {
        return $this->actingAsPlayer($this->player)->postJson('/ajax/answer', ['position' => $position, 'option' => $option]);
    }
}
