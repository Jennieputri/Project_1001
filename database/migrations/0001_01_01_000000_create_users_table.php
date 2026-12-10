<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users'))
        {
            return;
        }

        Schema::create('users', function (Blueprint $table): void
        {
            $table->id();
            $table->string('name', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'editor'])->default('admin');
            $table->timestamp('created_at')->useCurrent();
        });
    }
};
