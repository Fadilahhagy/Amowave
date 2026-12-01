<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_coach_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('focus_task_id')
                ->nullable()
                ->constrained('focus_tasks')
                ->nullOnDelete();

            $table->enum('role', ['user', 'assistant']);
            $table->enum('intent', ['daily_coach', 'task_breakdown'])->default('daily_coach');
            $table->text('content');
            $table->json('structured_payload')->nullable();
            $table->string('amo_expression', 20)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_coach_messages');
    }
};