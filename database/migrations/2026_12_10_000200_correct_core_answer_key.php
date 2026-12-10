<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('quiz_bank')
            ->where('question', 'Bagian serat optik tempat cahaya merambat disebut ...')
            ->where('option_a', 'Core')
            ->where('option_b', 'Jacket')
            ->where('correct_option', 'B')
            ->update(['correct_option' => 'A']);
    }
};
