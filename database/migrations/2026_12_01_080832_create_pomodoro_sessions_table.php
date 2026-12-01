<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pomodoro_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('focus_task_id')
                ->nullable()
                ->constrained('focus_tasks')
                ->nullOnDelete();
            $table->foreignId('youtube_playlist_id')
                ->nullable()
                ->constrained('youtube_playlists')
                ->nullOnDelete();

            $table->string('method_type', 30)->default('pomodoro');
            $table->enum('session_type', ['focus', 'short_break', 'long_break'])->default('focus');
            $table->enum('status', ['running', 'completed', 'cancelled'])->default('running');

            $table->unsignedInteger('planned_seconds');
            $table->unsignedInteger('actual_seconds')->default(0);

            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'started_at']);
            $table->index(['user_id', 'method_type', 'session_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pomodoro_sessions');
    }
};