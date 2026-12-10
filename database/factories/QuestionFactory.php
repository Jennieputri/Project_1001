<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuestionTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'template_id' => QuestionTemplate::factory(),
            'question' => fake()->unique()->sentence(8),
            'option_a' => 'Pilihan pertama',
            'option_b' => 'Pilihan kedua',
            'option_c' => 'Pilihan ketiga',
            'option_d' => 'Pilihan keempat',
            'correct_option' => fake()->randomElement(Question::OPTION_LETTERS),
        ];
    }
}
