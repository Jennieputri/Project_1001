<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    const LINKED_TABLES = ['quiz_bank', 'game_rooms'];

    public function up(): void
    {
        Schema::create('question_templates', function (Blueprint $table): void
        {
            $table->id();
            $table->string('name', 80);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('archived_at')->nullable()->index();
        });

        foreach (self::LINKED_TABLES as $linkedTable)
        {
            Schema::table($linkedTable, function (Blueprint $table): void
            {
                $table->foreignId('template_id')->nullable()->after('id')->constrained('question_templates')->restrictOnDelete();
            });
        }

        $this->moveExistingRowsIntoFirstTemplate();

        foreach (self::LINKED_TABLES as $linkedTable)
        {
            Schema::table($linkedTable, function (Blueprint $table): void
            {
                $table->unsignedBigInteger('template_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::LINKED_TABLES as $linkedTable)
        {
            Schema::table($linkedTable, function (Blueprint $table): void
            {
                $table->dropConstrainedForeignId('template_id');
            });
        }

        Schema::dropIfExists('question_templates');
    }

    private function moveExistingRowsIntoFirstTemplate(): void
    {
        $hasExistingRows = collect(self::LINKED_TABLES)->contains(fn (string $linkedTable): bool => DB::table($linkedTable)->exists());

        if (! $hasExistingRows)
        {
            return;
        }

        $templateId = DB::table('question_templates')->insertGetId(['name' => 'Fiber Optik Dasar']);

        foreach (self::LINKED_TABLES as $linkedTable)
        {
            DB::table($linkedTable)->update(['template_id' => $templateId]);
        }
    }
};
