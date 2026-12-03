@extends('layouts.amowave')

@section('title', 'Amowave — Focus Workspace')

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
    $initialSelectedPlaylistId = $activeSession?->youtube_playlist_id ?? $playlists->first()?->id;
@endphp

@section('content')
<div x-data="amowavePomodoro({
        csrf: '{{ csrf_token() }}',
        isAuthenticated: @js($user !== null),
        initialMood: @js($amoMood),
        sessionId: @js($initialSessionId),
        sessionType: @js($initialSessionType),
        remainingSeconds: @js($initialRemaining),
        isRunning: @js($initialIsRunning),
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
            coachClear: '{{ route('coach.clear') }}',
            clearTodaySessions: '{{ route('pomodoro.sessions.clear-today') }}',
        }
    })"
    x-init="init(); @if($errors->has('youtube_url')) activeDrawer = 'music'; @endif"
    :class="{
        'bg-[#FCFCFD] text-slate-950': theme === 'pure',
        'bg-[#F4F5F7] text-slate-950': theme === 'mist',
        'bg-[#F2F8FC] text-slate-950': theme === 'wave'
    }"
    class="min-h-screen flex flex-col justify-between relative overflow-hidden selection:bg-sky-500/15 selection:text-sky-900 transition-colors duration-700">

    {{-- AMBIENT RADIAL AURA (Subtle Atmospheric Depth) --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        <div :class="{
                'opacity-30 scale-100': theme === 'pure',
                'opacity-45 scale-105': theme === 'mist',
                'opacity-80 scale-110': theme === 'wave'
             }"
             class="absolute -top-[28%] left-1/2 -translate-x-1/2 w-[900px] h-[560px] rounded-full bg-gradient-to-b from-sky-200/45 via-cyan-100/25 to-transparent blur-3xl transition-all duration-1000">
        </div>
        <div x-show="isRunning"
             x-transition:enter="transition ease-out duration-1000"
             x-transition:enter-start="opacity-0 scale-90"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-700"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[540px] h-[540px] rounded-full bg-sky-300/15 blur-[110px]">
        </div>
    </div>

    {{-- TOPBAR: EDITORIAL SWISS HEADER --}}
    <header class="w-full max-w-7xl mx-auto px-6 sm:px-10 pt-7 flex items-center justify-between gap-4 z-20">
        {{-- Brand Wordmark --}}
        <a href="{{ url('/') }}" class="group inline-flex items-center gap-3 focus:outline-none">
            <div class="w-12 h-12 rounded-full backdrop-blur-md border border-slate-900/[0.08] flex items-center justify-center transition-transform duration-300 group-hover:scale-105">
                <x-amo-mascot mood="calm" size="sm" class="w-8 h-8" />
            </div>
            <div class="flex flex-col leading-tight">
                <span class="font-semibold text-base tracking-[-0.02em] text-slate-900">Amowave</span>
                <span class="hidden md:inline-block text-xs tracking-[0.14em] text-slate-400">
                    Focus Studio
                </span>
            </div>
        </a>

        {{-- Right Utility Cluster --}}
        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Minimalist Theme Dots --}}
            <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/70 backdrop-blur-md border border-slate-900/[0.06]">
                <span class="text-[11px] font-mono uppercase tracking-[0.14em] text-slate-400 mr-1">Surface</span>
                <button type="button" @click="theme = 'pure'" title="Pure Canvas"
                        :class="theme === 'pure' ? 'ring-1 ring-offset-2 ring-slate-900 scale-110' : 'opacity-60 hover:opacity-100'"
                        class="w-3.5 h-3.5 rounded-full bg-white border border-slate-300 transition-all duration-200 cursor-pointer"></button>
                <button type="button" @click="theme = 'mist'" title="Mineral Mist"
                        :class="theme === 'mist' ? 'ring-1 ring-offset-2 ring-slate-900 scale-110' : 'opacity-60 hover:opacity-100'"
                        class="w-3.5 h-3.5 rounded-full bg-slate-200 border border-slate-300 transition-all duration-200 cursor-pointer"></button>
                <button type="button" @click="theme = 'wave'" title="Tidal Sky"
                        :class="theme === 'wave' ? 'ring-1 ring-offset-2 ring-sky-600 scale-110' : 'opacity-60 hover:opacity-100'"
                        class="w-3.5 h-3.5 rounded-full bg-sky-300 border border-sky-400 transition-all duration-200 cursor-pointer"></button>
            </div>

            @auth
                <button type="button" @click="settingsOpen = true"
                        class="px-4 py-2 text-xs font-medium tracking-tight rounded-full bg-white/80 hover:bg-white backdrop-blur-md border border-slate-900/[0.08] text-slate-700 hover:text-slate-950 transition-all duration-200 cursor-pointer">
                    Preferences
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-2 text-xs font-medium tracking-tight rounded-full text-slate-500 hover:text-slate-900 hover:bg-slate-900/[0.04] transition-colors cursor-pointer">
                        Sign Out
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}"
                   class="px-4 py-2 text-xs font-medium tracking-tight rounded-full text-slate-600 hover:text-slate-950 transition-colors">
                    Sign In
                </a>
                <a href="{{ route('register') }}"
                   class="px-5 py-2 text-xs font-medium tracking-tight rounded-full bg-slate-900 hover:bg-slate-800 text-white transition-all duration-200">
                    Get Started
                </a>
            @endauth
        </div>
    </header>

    {{-- CENTER HERO: MONUMENTAL TIMER STAGE --}}
    <main class="flex-1 flex flex-col items-center justify-center px-6 py-6 z-10 text-center">

        {{-- Tactile Segmented Mode Switcher with Smooth Sliding Pill --}}
        <nav role="tablist"
             aria-label="Session Mode"
             class="relative grid grid-cols-3 p-1 mb-10 rounded-full bg-slate-900/[0.04] backdrop-blur-md border border-slate-900/[0.05] w-[360px] max-w-full select-none">

            {{-- Sliding White Pill Background --}}
            <span aria-hidden="true"
                  :class="{
                      'translate-x-0': sessionType === 'focus',
                      'translate-x-full': sessionType === 'short_break',
                      'translate-x-[200%]': sessionType === 'long_break'
                  }"
                  class="pointer-events-none absolute top-1 bottom-1 left-1 w-[calc((100%-0.5rem)/3)] rounded-full bg-white shadow-[0_1px_3px_rgba(15,23,42,0.08)] transition-transform duration-300 ease-in-out">
            </span>

            <button type="button"
                    role="tab"
                    :aria-selected="sessionType === 'focus'"
                    @click="switchMode('focus')"
                    :class="sessionType === 'focus' ? 'text-slate-950' : 'text-slate-500 hover:text-slate-900'"
                    class="relative z-10 py-2 rounded-full text-sm font-medium tracking-tight transition-colors duration-300 ease-in-out cursor-pointer">
                Focus
            </button>

            <button type="button"
                    role="tab"
                    :aria-selected="sessionType === 'short_break'"
                    @click="switchMode('short_break')"
                    :class="sessionType === 'short_break' ? 'text-slate-950' : 'text-slate-500 hover:text-slate-900'"
                    class="relative z-10 py-2 rounded-full text-sm font-medium tracking-tight transition-colors duration-300 ease-in-out cursor-pointer">
                Short Break
            </button>

            <button type="button"
                    role="tab"
                    :aria-selected="sessionType === 'long_break'"
                    @click="switchMode('long_break')"
                    :class="sessionType === 'long_break' ? 'text-slate-950' : 'text-slate-500 hover:text-slate-900'"
                    class="relative z-10 py-2 rounded-full text-sm font-medium tracking-tight transition-colors duration-300 ease-in-out cursor-pointer">
                Long Break
            </button>
        </nav>

        {{-- Live Status Micro-Label --}}
        <div class="inline-flex items-center gap-2 mb-3">
            <span :class="isRunning ? 'bg-sky-500 animate-pulse' : 'bg-slate-300'"
                  class="w-1.5 h-1.5 rounded-full transition-colors"></span>
            <p class="text-sm tracking-[0.18em] text-slate-500" x-text="statusCaption"></p>
        </div>

        {{-- Monumental Swiss Clock with Smooth Mode-Switch Transition --}}
        <div class="font-semibold tracking-[-0.05em] text-slate-900 select-none leading-[0.92] my-3 transition-all duration-300 ease-in-out"
             :class="[
                 isRunning ? 'scale-[1.01]' : 'scale-100',
                 timerSwitching ? 'opacity-0 translate-y-2 scale-[0.98]' : 'opacity-100 translate-y-0'
             ]"
             style="font-size: clamp(6.25rem, 17.5vw, 13rem); font-variant-numeric: tabular-nums;"
             x-text="formattedTime">
        </div>

        {{-- Subtle Session Counter Metadata + Inline Clear Button --}}
        <div class="relative z-30 mt-2 mb-9 flex items-center justify-center gap-2 text-sm text-slate-400 font-normal tracking-tight">
            <div>
                <span>Completed today: </span>
                <span class="font-mono font-medium text-slate-700" x-text="completedFocusToday"></span>
                <span x-text="completedFocusToday === 1 ? ' session' : ' sessions'"></span>
            </div>

            <button type="button"
                    x-show="completedFocusToday > 0"
                    x-cloak
                    @click.stop="clearTodaySessions()"
                    :title="confirmClearSessions ? 'Click again to reset' : 'Reset today\'s sessions'"
                    :class="confirmClearSessions
                        ? 'px-2.5 h-7 bg-rose-500 text-white shadow-xs'
                        : 'w-7 h-7 bg-slate-900/[0.05] text-slate-500 hover:text-rose-600 hover:bg-rose-50'"
                    class="relative z-30 rounded-full inline-flex items-center justify-center gap-1 text-[11px] font-medium transition-all duration-200 cursor-pointer select-none shrink-0">
                <x-lucide-rotate-ccw class="w-3.5 h-3.5 shrink-0 pointer-events-none" />
                <span x-show="confirmClearSessions" x-transition.opacity.duration.150ms class="pointer-events-none">Reset?</span>
            </button>
        </div>

        {{-- Primary Timer Action Controls --}}
        <div class="flex items-center justify-center gap-3">
            {{-- Start Button (Idle state) --}}
            <button type="button"
                    x-show="!isRunning && !isPaused"
                    @click="startTimer()"
                    class="inline-flex items-center gap-2.5 px-8 py-3.5 rounded-full bg-slate-950 hover:bg-slate-800 active:scale-[0.98] text-white text-sm font-medium tracking-tight shadow-[0_10px_28px_-8px_rgba(15,23,42,0.3)] transition-all duration-200 cursor-pointer">
                <x-lucide-play class="w-4 h-4 stroke-none fill-white" />
                <span x-text="sessionType === 'focus' ? 'Start Focus' : 'Start Break'"></span>
            </button>

            {{-- Pause & Reset Buttons (Running state) --}}
            <div x-show="isRunning" x-cloak class="flex items-center gap-2.5">
                <button type="button"
                        @click="pauseTimer()"
                        class="inline-flex items-center gap-2 px-7 py-3 rounded-full bg-slate-950 hover:bg-slate-800 active:scale-[0.98] text-white text-xs font-medium tracking-tight shadow-[0_8px_24px_-6px_rgba(15,23,42,0.28)] transition-all duration-200 cursor-pointer">
                    <x-lucide-pause class="w-3.5 h-3.5 stroke-none fill-white" />
                    <span>Pause</span>
                </button>

                <button type="button"
                        @click="cancelTimer()"
                        class="inline-flex items-center gap-1.5 px-5 py-3 rounded-full bg-white/85 hover:bg-white border border-slate-900/[0.08] text-slate-600 hover:text-slate-950 text-xs font-medium tracking-tight transition-all duration-200 cursor-pointer">
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </button>
            </div>

            {{-- Resume & Reset Buttons (Paused state) --}}
            <div x-show="!isRunning && isPaused" x-cloak class="flex items-center gap-2.5">
                <button type="button"
                        @click="resumeTimer()"
                        class="inline-flex items-center gap-2 px-7 py-3 rounded-full bg-slate-950 hover:bg-sky-600 active:scale-[0.98] text-white text-xs font-medium tracking-tight shadow-[0_8px_24px_-6px_rgba(15,23,42,0.28)] transition-all duration-200 cursor-pointer">
                    <x-lucide-play class="w-3.5 h-3.5 stroke-none fill-white" />
                    <span>Resume</span>
                </button>

                <button type="button"
                        @click="cancelTimer()"
                        class="inline-flex items-center gap-1.5 px-5 py-3 rounded-full bg-white/85 hover:bg-white border border-slate-900/[0.08] text-slate-600 hover:text-slate-950 text-xs font-medium tracking-tight transition-all duration-200 cursor-pointer">
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </button>
            </div>
        </div>
    </main>

    @include('pomodoro.partials.soundscape-drawer')
    @include('pomodoro.partials.coach-panel')

    @auth
        @include('pomodoro.partials.settings-modal')
    @endauth

    {{-- Toast Notification: Preferences Saved --}}
    <div x-show="preferencesSavedToast"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
         x-cloak
         class="fixed top-6 left-1/2 -translate-x-1/2 z-50 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-950/95 backdrop-blur-md text-white text-xs font-medium tracking-tight shadow-[0_12px_32px_-8px_rgba(15,23,42,0.28)] border border-white/10">
        <span class="w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
            <x-lucide-check class="w-3 h-3" />
        </span>
        <span>Preferences saved</span>
    </div>
</div>
@endsection

@push('scripts')
    @include('pomodoro.partials.script')
@endpush