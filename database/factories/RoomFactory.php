<?php

namespace Database\Factories;

use App\Models\QuestionTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'template_id' => QuestionTemplate::factory(),
            'room_code' => (string) fake()->unique()->numberBetween(100000, 999999),
            'title' => 'Sesi uji',
            'question_count' => 5,
            'seconds_per_question' => 30,
        ];
    }
}
