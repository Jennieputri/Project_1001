<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_bank', function (Blueprint $table): void
        {
            $table->string('explanation', 500)->nullable()->after('correct_option');
            $table->timestamp('archived_at')->nullable()->index();
        });

        Schema::table('game_rooms', function (Blueprint $table): void
        {
            $table->string('title', 120)->default('Kuis Fiber Optik')->after('room_code');
            $table->unsignedSmallInteger('question_count')->default(20)->after('title');
            $table->unsignedSmallInteger('seconds_per_question')->default(30)->after('question_count');
            $table->index(['status', 'id'], 'game_rooms_status_index');
        });

        Schema::table('lobby_players', function (Blueprint $table): void
        {
            $table->unsignedInteger('points')->default(0)->after('score');
            $table->unsignedSmallInteger('current_streak')->default(0)->after('points');
            $table->unsignedSmallInteger('best_streak')->default(0)->after('current_streak');
            $table->unsignedBigInteger('question_started_ms')->nullable()->after('best_streak');
            $table->unique(['room_id', 'participant_name'], 'lobby_players_room_name_unique');
            $table->index(['room_id', 'points'], 'lobby_players_ranking_index');
        });

        Schema::table('lobby_answers', function (Blueprint $table): void
        {
            $table->enum('selected_option', ['A', 'B', 'C', 'D'])->nullable()->change();
            $table->unsignedInteger('points_awarded')->default(0)->after('is_correct');
            $table->unsignedInteger('response_ms')->default(0)->after('points_awarded');
        });

        Schema::create('room_questions', function (Blueprint $table): void
        {
            $table->foreignId('room_id')->constrained('game_rooms')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_bank')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['room_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_questions');

        DB::table('lobby_answers')->whereNull('selected_option')->delete();

        Schema::table('lobby_answers', function (Blueprint $table): void
        {
            $table->enum('selected_option', ['A', 'B', 'C', 'D'])->nullable(false)->change();
            $table->dropColumn(['points_awarded', 'response_ms']);
        });

        Schema::table('lobby_players', function (Blueprint $table): void
        {
            $table->index('room_id', 'idx_lobby_players_room_restored');
            $table->dropUnique('lobby_players_room_name_unique');
            $table->dropIndex('lobby_players_ranking_index');
            $table->dropColumn(['points', 'current_streak', 'best_streak', 'question_started_ms']);
        });

        Schema::table('game_rooms', function (Blueprint $table): void
        {
            $table->dropIndex('game_rooms_status_index');
            $table->dropColumn(['title', 'question_count', 'seconds_per_question']);
        });

        Schema::table('quiz_bank', function (Blueprint $table): void
        {
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['explanation', 'archived_at']);
        });
    }
};
