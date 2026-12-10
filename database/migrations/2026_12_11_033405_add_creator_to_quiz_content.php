<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    const CREATED_CONTENT = ['question_templates', 'quiz_bank', 'game_rooms'];

    public function up(): void
    {
        foreach (self::CREATED_CONTENT as $contentTable)
        {
            Schema::table($contentTable, function (Blueprint $table): void
            {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::CREATED_CONTENT as $contentTable)
        {
            Schema::table($contentTable, function (Blueprint $table): void
            {
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }
};
