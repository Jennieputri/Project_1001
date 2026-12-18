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

class QuestionTemplateTest extends TestCase
{
    use RefreshDatabase;

    private QuestionTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        $this->template = QuestionTemplate::factory()->has(Question::factory()->count(5), 'questions')->create(['name' => 'Dasar GPON']);
        $this->actingAs(User::factory()->create());
        $this->withPageToken();
    }

    public function test_rooms_with_the_same_template_get_the_same_questions(): void
    {
        QuestionTemplate::factory()->has(Question::factory()->count(5), 'questions')->create();
        $expectedIds = $this->template->questions()->pluck('id')->sort()->values()->all();

        foreach (['Batch pagi', 'Batch sore'] as $title)
        {
            $this->postJson('/ajax/admin/rooms', [
                'template_id' => $this->template->id,
                'title' => $title,
                'question_count' => 5,
                'seconds_per_question' => 30,
            ])->assertCreated();
            $room = Room::firstWhere('title', $title);
            Player::factory()->for($room)->create();
            app(RoomService::class)->start($room);

            $this->assertSame($expectedIds, $room->questions()->pluck('quiz_bank.id')->sort()->values()->all());
        }
    }

    public function test_template_is_created_renamed_and_listed_with_counts(): void
    {
        $this->postJson('/ajax/admin/templates', ['name' => 'Penyambungan FTTH'])->assertCreated();
        $this->postJson('/ajax/admin/templates', [
            'name' => 'Dasar GPON',
        ])->assertUnprocessable()->assertJsonPath('errors.name.0', 'Nama template ini sudah dipakai.');
        $this->putJson("/ajax/admin/templates/{$this->template->id}", ['name' => 'Dasar GPON'])->assertOk();
        $this->putJson("/ajax/admin/templates/{$this->template->id}", ['name' => 'GPON Lanjutan'])->assertOk();

        $this->getJson('/ajax/admin/templates?search=Lanjutan')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('rows.0.question_count', 5);
    }

    public function test_creator_is_recorded_from_the_session_and_shown(): void
    {
        $otherAdmin = User::factory()->create();
        $creator = User::factory()->create(['name' => 'Rina Operasional']);
        $this->actingAs($creator);

        $this->postJson('/ajax/admin/templates', ['name' => 'Template Rina', 'created_by' => $otherAdmin->id])->assertCreated();
        $template = QuestionTemplate::firstWhere('name', 'Template Rina');
        Question::factory()->count(5)->for($template, 'template')->create();
        $this->postJson('/ajax/admin/rooms', [
            'template_id' => $template->id,
            'title' => 'Room Rina',
            'question_count' => 5,
            'seconds_per_question' => 30,
        ])->assertCreated();

        $this->assertSame($creator->id, $template->created_by);
        $listings = ['/ajax/admin/templates?search=Rina', "/ajax/admin/templates/{$template->id}/questions", '/ajax/admin/rooms?search=Rina'];

        foreach ($listings as $listing)
        {
            $this->getJson($listing)->assertOk()->assertJsonPath('rows.0.creator', 'Dibuat oleh Rina Operasional');
        }

        $this->app['session']->invalidate();
        $this->actingAs($otherAdmin)->withPageToken()->putJson("/ajax/admin/templates/{$template->id}", ['name' => 'Template Rina Baru'])->assertOk();
        $this->assertSame($creator->id, $template->fresh()->created_by);

        $creator->delete();
        $this->getJson('/ajax/admin/templates?search=Rina')->assertOk()->assertJsonPath('rows.0.creator', 'Pembuat tidak tercatat');
    }

    public function test_questions_are_listed_per_template(): void
    {
        $otherTemplate = QuestionTemplate::factory()->has(Question::factory()->count(2), 'questions')->create();

        $this->getJson("/ajax/admin/templates/{$otherTemplate->id}/questions")->assertOk()->assertJsonPath('total', 2);
    }

    public function test_template_in_use_by_a_waiting_room_cannot_be_archived(): void
    {
        $room = Room::factory()->for($this->template, 'template')->create();
        $this->deleteJson("/ajax/admin/templates/{$this->template->id}")->assertConflict();

        $room->delete();
        $this->deleteJson("/ajax/admin/templates/{$this->template->id}")->assertOk();
        $this->assertSoftDeleted($this->template, deletedAtColumn: 'archived_at');
        $this->postJson('/ajax/admin/rooms', [
            'template_id' => $this->template->id,
            'title' => 'Batch malam',
            'question_count' => 5,
            'seconds_per_question' => 30,
        ])->assertUnprocessable();
    }

    public function test_pages_open_for_admin(): void
    {
        $this->get('/admin/questions')->assertOk();
        $this->get("/admin/questions/{$this->template->id}")->assertOk()->assertSee('Dasar GPON');
        $this->get("/admin?template={$this->template->id}")->assertOk()->assertSee('Dasar GPON');
    }
}
