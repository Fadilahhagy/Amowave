@extends('layouts.amowave')

@section('title', 'Amowave — Pomodoro')

@php
    $focusDuration = (int) ($user?->focus_duration ?? 25);
    $shortBreakDuration = (int) ($user?->short_break_duration ?? 5);
    $longBreakDuration = (int) ($user?->long_break_duration ?? 15);
    $amoMood = $user?->amo_mood ?? 'calm';

    $initialRemaining = $activeSession
        ? max(0, $activeSession->planned_seconds - (int) $activeSession->started_at->diffInSeconds(now()))
        : $focusDuration * 60;

    $initialSessionType = $activeSession?->session_type ?? 'focus';
    $initialSessionId = $activeSession?->id;
    $initialIsRunning = $activeSession !== null;
    $initialSelectedTaskId = $activeSession?->focus_task_id ?? $tasks->first()?->id;
    $initialSelectedPlaylistId = $activeSession?->youtube_playlist_id ?? $playlists->first()?->id;
@endphp

@section('topbar')
    <header class="bg-white border-b border-slate-200/80 sticky top-0 z-30">
        <div class="max-w-[1440px] mx-auto px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-amo-mascot :mood="$amoMood" size="sm" />
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-lg tracking-tight text-slate-900">Amowave</span>
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-sky-50 text-[#0284C7] border border-sky-200/70">
                            Pomodoro
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        @auth
                            Halo, <span class="font-medium text-slate-700">{{ $user->name }}</span>
                        @else
                            Mode Tamu · <a href="{{ route('register') }}" class="text-[#0284C7] hover:underline font-medium">Daftar</a> untuk menyimpan progres
                        @endauth
                    </p>
                </div>
            </div>

            <div class="hidden md:flex items-center gap-6 text-sm">
                <div class="flex items-center gap-2 bg-[#F8FAFC] px-3.5 py-1.5 rounded-xl border border-slate-200/70">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0EA5E9]"></span>
                    <span class="text-slate-500">Pomodoro Selesai:</span>
                    <span class="font-bold text-slate-900">{{ $completedFocusToday }}</span>
                </div>
                <div class="text-slate-500">
                    Fokus Hari Ini:
                    <span class="font-semibold text-slate-800">{{ gmdate('H\j i\m', $totalFocusSecondsToday) }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @auth
                    <button type="button" @click="$dispatch('open-pomodoro-settings')"
                            class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition cursor-pointer">
                        Pengaturan Timer
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="px-3.5 py-2 text-xs font-semibold rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-[#0284C7] hover:bg-[#0EA5E9] text-white transition">
                        Daftar Gratis
                    </a>
                @endauth
            </div>
        </div>
    </header>
@endsection

@section('content')
    <div x-data="amowavePomodoro({
        csrf: '{{ csrf_token() }}',
        isAuthenticated: @js($user !== null),
        initialMood: @js($amoMood),
        sessionId: @js($initialSessionId),
        sessionType: @js($initialSessionType),
        remainingSeconds: @js($initialRemaining),
        isRunning: @js($initialIsRunning),
        selectedTaskId: @js($initialSelectedTaskId),
        selectedPlaylistId: @js($initialSelectedPlaylistId),
        completedFocusToday: @js($completedFocusToday),
        autoStartBreaks: @js((bool) ($user?->auto_start_breaks ?? false)),
        autoStartPomodoros: @js((bool) ($user?->auto_start_pomodoros ?? false)),
        durations: {
            focus: @js($focusDuration),
            short_break: @js($shortBreakDuration),
            long_break: @js($longBreakDuration),
        },
        playlists: @js($playlists),
        coachMessages: @js($coachMessages),
        routes: {
            login: '{{ route('login') }}',
            startSession: '{{ route('pomodoro.start') }}',
            completeSessionTemplate: '{{ url('/pomodoro/sessions/__ID__/complete') }}',
            cancelSessionTemplate: '{{ url('/pomodoro/sessions/__ID__/cancel') }}',
            updateSettings: '{{ route('pomodoro.settings.update') }}',
            coachChat: '{{ route('coach.chat') }}',
            coachBreakdown: '{{ route('coach.breakdown') }}',
            subtasksBatch: '{{ route('tasks.subtasks.batch') }}',
        }
    })" x-init="init()" @open-pomodoro-settings.window="settingsOpen = true" class="flex-1 flex flex-col">

        <main class="max-w-[1440px] w-full mx-auto px-6 py-6 grid grid-cols-12 gap-6 flex-1">
            @include('pomodoro.partials.tasks-panel')
            @include('pomodoro.partials.timer-youtube-panel')
            @include('pomodoro.partials.coach-panel')
        </main>

        @auth
            @include('pomodoro.partials.settings-modal')
        @endauth
    </div>
@endsection

@push('scripts')
    @include('pomodoro.partials.script')
@endpush