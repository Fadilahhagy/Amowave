<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('focus_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('focus_tasks')
                ->cascadeOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('estimated_pomodoros')->default(1);
            $table->unsignedSmallInteger('completed_pomodoros')->default(0);
            $table->boolean('is_completed')->default(false);
            $table->boolean('is_ai_generated')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->date('target_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'parent_id', 'is_completed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('focus_tasks');
    }
};