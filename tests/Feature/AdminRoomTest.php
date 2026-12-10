<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Question;
use App\Models\QuestionTemplate;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoomTest extends TestCase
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

    public function test_room_lifecycle(): void
    {
        $this->postJson('/ajax/admin/rooms', $this->roomPayload())->assertCreated();
        $room = Room::sole();

        $this->postJson("/ajax/admin/rooms/{$room->room_code}/start")->assertConflict();
        Player::factory()->for($room)->create();
        $this->postJson("/ajax/admin/rooms/{$room->room_code}/start")->assertOk();
        $this->deleteJson("/ajax/admin/rooms/{$room->room_code}")->assertConflict();
        $this->getJson("/ajax/admin/rooms/{$room->room_code}/monitor")->assertOk()->assertJsonCount(5, 'questions')->assertJsonCount(1, 'players');
        $this->postJson("/ajax/admin/rooms/{$room->room_code}/finish")->assertOk();
        $this->deleteJson("/ajax/admin/rooms/{$room->room_code}")->assertOk();
        $this->assertDatabaseEmpty('lobby_players');
    }

    public function test_room_cannot_ask_for_more_questions_than_available(): void
    {
        $this->postJson('/ajax/admin/rooms', $this->roomPayload(['question_count' => 20]))->assertConflict();
    }

    public function test_search_treats_wildcards_and_quotes_as_text(): void
    {
        $this->getJson("/ajax/admin/templates/{$this->template->id}/questions?search=".urlencode('%'))->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/ajax/admin/templates/{$this->template->id}/questions?search=".urlencode("' OR 1=1 -- "))->assertOk()->assertJsonPath('total', 0);
    }

    public function test_question_crud_archives_instead_of_deleting(): void
    {
        $payload = [
            'question' => 'Alat untuk memotong serat?',
            'option_a' => 'Cleaver',
            'option_b' => 'OTDR',
            'option_c' => 'OPM',
            'option_d' => 'VFL',
            'correct_option' => 'A',
        ];
        $this->postJson("/ajax/admin/templates/{$this->template->id}/questions", $payload)->assertCreated();
        $question = Question::latest('id')->first();
        $this->putJson("/ajax/admin/questions/{$question->id}", [...$payload, 'explanation' => 'Cleaver membuat potongan rata.'])->assertOk();
        $this->putJson("/ajax/admin/questions/{$question->id}", [...$payload, 'option_b' => 'Cleaver'])->assertUnprocessable();
        $this->deleteJson("/ajax/admin/questions/{$question->id}")->assertOk();
        $this->assertSoftDeleted($question, deletedAtColumn: 'archived_at');
    }

    public function test_export_neutralizes_spreadsheet_formulas(): void
    {
        $room = Room::factory()->for($this->template, 'template')->create();
        Player::factory()->for($room)->create(['participant_name' => '=HYPERLINK("http://x")']);
        app(RoomService::class)->start($room);

        $content = $this->get("/admin/rooms/{$room->room_code}/export")->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $content);
    }

    private function roomPayload(array $changes = []): array
    {
        return ['template_id' => $this->template->id, 'title' => 'Batch Teknisi', 'question_count' => 5, 'seconds_per_question' => 30, ...$changes];
    }
}
