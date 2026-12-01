<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // Pengaturan Siklus Pomodoro (dalam menit)
            $table->unsignedSmallInteger('focus_duration')->default(25);
            $table->unsignedSmallInteger('short_break_duration')->default(5);
            $table->unsignedSmallInteger('long_break_duration')->default(15);
            $table->unsignedTinyInteger('long_break_interval')->default(4);
            $table->boolean('auto_start_breaks')->default(false);
            $table->boolean('auto_start_pomodoros')->default(false);

            // State ekspresi maskot Amo: calm | locked-in | rest | celebrate
            $table->string('amo_mood', 20)->default('calm');

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};