<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createWhenMissing('quiz_bank', function (Blueprint $table): void
        {
            $table->id();
            $table->text('question');
            $table->string('option_a', 500);
            $table->string('option_b', 500);
            $table->string('option_c', 500);
            $table->string('option_d', 500);
            $table->enum('correct_option', ['A', 'B', 'C', 'D'])->default('A');
            $table->timestamp('created_at')->useCurrent();
        });

        $this->createWhenMissing('game_rooms', function (Blueprint $table): void
        {
            $table->id();
            $table->string('room_code', 30)->unique();
            $table->enum('status', ['waiting', 'started', 'completed'])->default('waiting');
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
        });

        $this->createWhenMissing('lobby_players', function (Blueprint $table): void
        {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained('game_rooms')->nullOnDelete();
            $table->char('participant_token', 64)->unique();
            $table->string('participant_name', 100);
            $table->unsignedInteger('score')->default(0);
            $table->boolean('finished')->default(false);
            $table->timestamp('joined_at')->useCurrent();
        });

        $this->createWhenMissing('lobby_answers', function (Blueprint $table): void
        {
            $table->id();
            $table->foreignId('participant_id')->constrained('lobby_players')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_bank')->cascadeOnDelete();
            $table->enum('selected_option', ['A', 'B', 'C', 'D']);
            $table->boolean('is_correct')->default(false);
            $table->timestamp('answered_at')->useCurrent();
            $table->unique(['participant_id', 'question_id'], 'participant_question');
        });
    }

    private function createWhenMissing(string $tableName, Closure $definition): void
    {
        if (! Schema::hasTable($tableName))
        {
            Schema::create($tableName, $definition);
        }
    }
};
