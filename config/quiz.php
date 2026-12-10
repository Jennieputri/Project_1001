<?php

return [
    'question_count' => [
        'minimum' => 5,
        'default' => 20,
        'maximum' => 50,
    ],

    'seconds_choices' => [15, 20, 30, 45, 60],
    'default_seconds' => 30,

    'maximum_players' => 200,

    'open_rooms' => [
        'shown' => 8,
        'cache_seconds' => 3,
    ],

    'report' => [
        'daily_until_days' => 31,
        'weekly_until_days' => 184,
        'longest_days' => 1830,
        'hardest_questions' => 5,
    ],

    'late_answer_grace_ms' => 1500,

    'points' => [
        'correct_base' => 500,
        'speed_bonus' => 500,
        'streak_step' => 50,
        'streak_maximum' => 250,
    ],
];
