<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\Player;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenRoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_waiting_rooms_are_listed_without_participant_names(): void
    {
        $waitingRoom = Room::factory()->create();
        $player = Player::factory()->for($waitingRoom)->create();
        Room::factory()->create(['status' => RoomStatus::Started]);
        Room::factory()->create(['status' => RoomStatus::Completed]);

        $response = $this->withPageToken()->getJson('/ajax/open-rooms')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('rooms.0.code', $waitingRoom->room_code)
            ->assertJsonPath('rooms.0.player_count', 1);

        $this->assertSame(['code', 'title', 'question_count', 'seconds', 'player_count', 'opened'], array_keys($response->json('rooms.0')));
        $this->assertStringNotContainsString($player->participant_name, $response->getContent());
    }

    public function test_full_rooms_are_hidden_and_the_list_is_bounded(): void
    {
        config(['quiz.maximum_players' => 1, 'quiz.open_rooms.shown' => 2]);
        $fullRoom = Room::factory()->create();
        Player::factory()->for($fullRoom)->create();
        Room::factory()->count(3)->create();

        $this->withPageToken()->getJson('/ajax/open-rooms')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonCount(2, 'rooms')
            ->assertJsonMissing(['code' => $fullRoom->room_code]);
    }

    public function test_list_is_refused_without_the_page_token(): void
    {
        $this->getJson('/ajax/open-rooms')->assertForbidden();
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')->getJson('/ajax/open-rooms')->assertStatus(419);
    }
}
