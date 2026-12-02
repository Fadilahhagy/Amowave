<?php

use App\Http\Controllers\AiCoachController;
use App\Http\Controllers\FocusTaskController;
use App\Http\Controllers\PomodoroController;
use App\Http\Controllers\PomodoroPageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\YoutubePlaylistController;
use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman utama langsung membuka halaman Pomodoro (bisa diakses guest maupun user login)
Route::get('/', [PomodoroPageController::class, 'index'])->name('pomodoro.index');
Route::get('/pomodoro', [PomodoroPageController::class, 'index'])->name('pomodoro.page');
Route::get('/dashboard', [PomodoroPageController::class, 'index'])->name('dashboard');
Route::get('/workspace', [PomodoroPageController::class, 'index'])->name('workspace.index');

// Route aksi yang menyimpan ke database tetap dilindungi auth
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

    Route::post('/coach/chat', [AiCoachController::class, 'chat'])->name('coach.chat');
    Route::post('/coach/breakdown', [AiCoachController::class, 'breakdown'])->name('coach.breakdown');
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