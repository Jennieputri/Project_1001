<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlayerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'participant_token' => bin2hex(random_bytes(32)),
            'participant_name' => fake()->unique()->name(),
        ];
    }
}
