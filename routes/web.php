<?php

use App\Http\Controllers\AiCoachController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\FocusTaskController;
use App\Http\Controllers\PomodoroController;
use App\Http\Controllers\PomodoroPageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\YoutubePlaylistController;
use Illuminate\Support\Facades\Route;

Route::get('/wallpapers/japan', [PomodoroController::class, 'japanWallpapers'])
    ->name('wallpapers.japan');

// Main entry points open the Pomodoro workspace directly (accessible to both guests and authenticated users)
Route::get('/', [PomodoroPageController::class, 'index'])->name('pomodoro.index');
Route::get('/pomodoro', [PomodoroPageController::class, 'index'])->name('pomodoro.page');
Route::get('/dashboard', [PomodoroPageController::class, 'index'])->name('dashboard');
Route::get('/workspace', [PomodoroPageController::class, 'index'])->name('workspace.index');

// Persistence and user-specific actions require authentication
Route::middleware(['auth'])->group(function () {
    Route::prefix('pomodoro')->name('pomodoro.')->group(function () {
        Route::post('/start', [PomodoroController::class, 'start'])->name('start');
        Route::post('/sessions/{session}/complete', [PomodoroController::class, 'complete'])->name('complete');
        Route::post('/sessions/{session}/cancel', [PomodoroController::class, 'cancel'])->name('cancel');
        Route::put('/settings', [PomodoroController::class, 'updateSettings'])->name('settings.update');
        Route::delete('/sessions/today', [PomodoroController::class, 'clearToday'])
            ->name('sessions.clear-today');
    });

    Route::post('/tasks', [FocusTaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}', [FocusTaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [FocusTaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('/tasks/subtasks/batch', [FocusTaskController::class, 'storeSubtasksBatch'])->name('tasks.subtasks.batch');

    Route::post('/playlists', [YoutubePlaylistController::class, 'store'])->name('playlists.store');
    Route::put('/playlists/{playlist}', [YoutubePlaylistController::class, 'update'])->name('playlists.update');
    Route::patch('/playlists/{playlist}/favorite', [YoutubePlaylistController::class, 'toggleFavorite'])->name('playlists.favorite');
    Route::delete('/playlists/{playlist}', [YoutubePlaylistController::class, 'destroy'])->name('playlists.destroy');

    // Rate-limit AI Coach endpoints to max 10 requests per minute per user
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/coach/chat', [AiCoachController::class, 'chat'])->name('coach.chat');
        Route::post('/coach/breakdown', [AiCoachController::class, 'breakdown'])->name('coach.breakdown');
    });
    Route::delete('/coach/messages', [AiCoachController::class, 'clear'])->name('coach.clear');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

require __DIR__.'/auth.php';