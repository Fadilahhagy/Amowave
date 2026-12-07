@extends('layouts.amowave')

@section('title', 'Amowave | Focus Workspace')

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
            japanWallpapers: '{{ route('wallpapers.japan') }}',
        }
    })"
    x-init="init(); @if($errors->has('youtube_url')) activeDrawer = 'music'; @endif"
    :class="{
        'bg-[#FCFCFD] text-slate-950': theme === 'pure',
        'bg-[#F4F5F7] text-slate-950': theme === 'mist',
        'bg-[#F2F8FC] text-slate-950': theme === 'wave'
    }"
    class="min-h-screen flex flex-col justify-between relative overflow-hidden selection:bg-sky-500/15 selection:text-sky-900 transition-colors duration-700">

    {{-- AMBIENT RADIAL AURA + OPTIONAL JAPAN PHOTO BACKGROUND --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        {{-- Photo Wallpaper Layer --}}
        <div x-show="bgPhoto"
             x-transition:enter="transition ease-out duration-700"
             x-transition:enter-start="opacity-0 scale-105"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-500"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             x-cloak
             class="absolute inset-0">
            <img :src="bgPhoto?.url"
                 :alt="bgPhoto?.title || 'Japan Background'"
                 class="w-full h-full object-cover object-center transition-all duration-700">

            {{-- Subtle Dark Tint only when White text is selected --}}
            <div :class="whiteText ? 'bg-slate-950/38' : 'bg-transparent'"
                 class="absolute inset-0 transition-colors duration-500"></div>
        </div>

        {{-- Original Radial Aura (Shown when using Pure / Mist / Wave themes) --}}
        <div x-show="!bgPhoto"
             :class="{
                'opacity-30 scale-100': theme === 'pure',
                'opacity-45 scale-105': theme === 'mist',
                'opacity-80 scale-110': theme === 'wave'
             }"
             class="absolute -top-[28%] left-1/2 -translate-x-1/2 w-[900px] h-[560px] rounded-full bg-gradient-to-b from-sky-200/45 via-cyan-100/25 to-transparent blur-3xl transition-all duration-1000">
        </div>
        <div x-show="isRunning && !bgPhoto"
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
<header class="relative w-full max-w-7xl mx-auto px-3.5 sm:px-10 pt-4 sm:pt-7 flex items-center justify-between gap-1.5 sm:gap-4 z-20">
        {{-- Brand Wordmark --}}
        <a href="{{ url('/') }}" class="group inline-flex items-center gap-2 sm:gap-3 shrink-0 focus:outline-none">
            <div :class="hudDark ? 'bg-slate-900/50 border-white/15' : 'bg-white/80 border-slate-900/[0.08]'"
                 class="w-9 h-9 sm:w-12 sm:h-12 rounded-full backdrop-blur-md border flex items-center justify-center transition-all duration-300 group-hover:scale-105 shrink-0">
                <x-amo-mascot mood="calm" size="sm" class="w-7 h-7 sm:w-8 sm:h-8" />
            </div>
            <div class="hidden sm:flex flex-col leading-tight">
                <span :class="hudDark ? 'text-white drop-shadow-xs' : 'text-slate-900'"
                      class="font-semibold text-base tracking-[-0.02em] transition-colors">Amowave</span>
                <span :class="hudDark ? 'text-white/75' : 'text-slate-400'"
                      class="hidden md:inline-block text-xs tracking-[0.14em] transition-colors">Focus Studio</span>
            </div>
        </a>

        {{-- Right Utility Cluster --}}
        <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
            {{-- Surface & Japan Wallpaper Picker --}}
            <div class="sm:relative" @click.outside="wallpaperPickerOpen = false">
                <div :class="hudDark ? 'bg-slate-950/55 border-white/15' : 'bg-white/80 border-slate-900/[0.08]'"
                     class="flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 rounded-full backdrop-blur-md border transition-colors duration-300">
                    <span :class="hudDark ? 'text-white/60' : 'text-slate-400'"
                          class="hidden md:inline text-[11px] font-mono uppercase tracking-[0.14em] mr-0.5 transition-colors">Surface</span>

                    {{-- 3 Original Amowave Themes --}}
                    <button type="button" @click="selectOriginalTheme('pure')" title="Pure Canvas"
                            :class="!bgPhoto && theme === 'pure' ? 'ring-1 ring-offset-2 ring-slate-900 scale-110' : 'opacity-65 hover:opacity-100'"
                            class="w-3.5 h-3.5 rounded-full bg-white border border-slate-300 transition-all duration-200 cursor-pointer shrink-0"></button>
                    <button type="button" @click="selectOriginalTheme('mist')" title="Mineral Mist"
                            :class="!bgPhoto && theme === 'mist' ? 'ring-1 ring-offset-2 ring-slate-900 scale-110' : 'opacity-65 hover:opacity-100'"
                            class="w-3.5 h-3.5 rounded-full bg-slate-200 border border-slate-300 transition-all duration-200 cursor-pointer shrink-0"></button>
                    <button type="button" @click="selectOriginalTheme('wave')" title="Tidal Sky"
                            :class="!bgPhoto && theme === 'wave' ? 'ring-1 ring-offset-2 ring-sky-600 scale-110' : 'opacity-65 hover:opacity-100'"
                            class="w-3.5 h-3.5 rounded-full bg-sky-300 border border-sky-400 transition-all duration-200 cursor-pointer shrink-0"></button>

                    <span :class="hudDark ? 'bg-white/15' : 'bg-slate-900/[0.08]'" class="h-3.5 w-px mx-0.5"></span>

                    {{-- Trigger Popover Japan Wallpapers --}}
                    <button type="button"
                            @click="toggleWallpaperPicker()"
                            title="Japan Scenery Wallpapers"
                            :class="bgPhoto || wallpaperPickerOpen
                                ? 'bg-sky-500 text-white shadow-2xs'
                                : (hudDark ? 'text-white/80 hover:text-white hover:bg-white/10' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-900/[0.05]')"
                            class="w-6 h-6 rounded-full inline-flex items-center justify-center transition-colors duration-200 cursor-pointer shrink-0">
                        <x-lucide-image class="w-3.5 h-3.5 pointer-events-none" />
                    </button>
                </div>

                {{-- Popover Gallery: Free Unsplash Japan Photos --}}
                <div x-show="wallpaperPickerOpen"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                     x-cloak
                     class="absolute left-3.5 right-3.5 sm:left-auto sm:right-0 mt-2.5 sm:w-[350px] bg-white/95 backdrop-blur-2xl rounded-3xl border border-slate-900/[0.08] shadow-[0_24px_60px_-15px_rgba(15,23,42,0.18)] p-4 z-50 text-left">

                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-900/[0.06]">
                        <div>
                            <h3 class="text-sm font-semibold tracking-tight text-slate-950">Japan Scenery</h3>
                        </div>

                        <div class="flex items-center gap-1.5">
                            {{-- Generate / Shuffle New Batch of Japan Photos --}}
                            <button type="button"
                                    @click="fetchJapanWallpapers(true)"
                                    :disabled="wallpapersLoading"
                                    title="Generate new Japan photos"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-950 hover:bg-sky-600 disabled:opacity-40 text-white text-[11px] font-medium transition-colors duration-200 cursor-pointer">
                                <x-lucide-sparkles class="w-3 h-3 pointer-events-none" ::class="wallpapersLoading ? 'animate-spin' : ''" />
                                <span x-text="wallpapersLoading ? 'Loading...' : 'Generate'"></span>
                            </button>

                            {{-- Reset back to Original Theme --}}
                            <button type="button"
                                    x-show="bgPhoto"
                                    @click="selectOriginalTheme(theme)"
                                    title="Back to original theme"
                                    class="px-2.5 py-1 rounded-full bg-slate-900/[0.05] hover:bg-rose-50 text-slate-600 hover:text-rose-600 text-[11px] font-medium transition-colors duration-200 cursor-pointer">
                                Clear
                            </button>
                        </div>
                    </div>

                    {{-- HUD Theme Toggle (Light / Dark) --}}
                    <div x-show="bgPhoto" class="flex items-center justify-between mb-3 px-3 py-1.5 rounded-2xl bg-slate-900/[0.03] border border-slate-900/[0.04] text-[11px]">
                        <span class="inline-flex items-center gap-1.5 text-slate-500 font-medium">
                            <x-lucide-sun-moon class="w-3.5 h-3.5 text-slate-400 pointer-events-none" />
                            <span>HUD Theme</span>
                        </span>
                        <div class="inline-flex rounded-full bg-slate-900/[0.06] p-0.5">
                            <button type="button"
                                    @click="setHudDark(false)"
                                    :class="!hudDark ? 'bg-white text-slate-950 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                    class="px-2.5 py-0.5 rounded-full font-medium transition-colors cursor-pointer">
                                Light
                            </button>
                            <button type="button"
                                    @click="setHudDark(true)"
                                    :class="hudDark ? 'bg-slate-950 text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                                    class="px-2.5 py-0.5 rounded-full font-medium transition-colors cursor-pointer">
                                Dark
                            </button>
                        </div>
                    </div>

                    {{-- Photo Thumbnail Grid --}}
                    <div class="grid grid-cols-3 gap-2 max-h-[210px] overflow-y-auto pr-0.5">
                        <template x-for="photo in japanPhotos" :key="photo.id">
                            <button type="button"
                                    @click="selectJapanPhoto(photo)"
                                    :title="photo.title + ' — ' + photo.author"
                                    :class="bgPhoto?.id === photo.id
                                        ? 'ring-2 ring-sky-500 ring-offset-1 scale-[0.98]'
                                        : 'hover:opacity-90'"
                                    class="group relative aspect-[4/3] rounded-xl overflow-hidden bg-slate-100 border border-slate-900/[0.06] transition-all duration-200 cursor-pointer">
                                <img :src="photo.thumb"
                                     :alt="photo.title"
                                     loading="lazy"
                                     class="w-full h-full object-cover">
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/70 via-slate-950/20 to-transparent p-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <p class="text-[9px] text-white truncate leading-tight" x-text="photo.title"></p>
                                </div>
                            </button>
                        </template>
                    </div>

                    {{-- Attribution Footer --}}
                    <div class="mt-3 pt-2 border-t border-slate-900/[0.05] flex items-center justify-between text-[10px] text-slate-400">
                        <span x-show="bgPhoto" class="truncate max-w-[190px]">
                            Photo by <span class="text-slate-600 font-medium" x-text="bgPhoto?.author"></span>
                        </span>
                        <span x-show="!bgPhoto">Select a scene or click Generate</span>
                        <a :href="bgPhoto?.link || 'https://unsplash.com/s/photos/japan?license=free'"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="text-sky-600 hover:underline shrink-0">
                            Source ↗
                        </a>
                    </div>
                </div>
            </div>

            @auth
                <button type="button" @click="settingsOpen = true"
                        title="Preferences"
                        :class="hudDark
                            ? 'bg-slate-950/55 hover:bg-slate-900/75 border-white/15 text-white'
                            : 'bg-white/80 hover:bg-white border-slate-900/[0.08] text-slate-700 hover:text-slate-950'"
                        class="inline-flex items-center justify-center gap-1.5 p-2 sm:px-4 sm:py-2 text-xs font-medium tracking-tight rounded-full backdrop-blur-md border transition-all duration-200 cursor-pointer shrink-0">
                    <x-lucide-sliders-horizontal class="w-3.5 h-3.5 sm:hidden pointer-events-none" />
                    <span class="hidden sm:inline">Preferences</span>
                </button>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            title="Sign Out"
                            :class="hudDark
                                ? 'text-white/85 hover:text-white hover:bg-white/15 drop-shadow-xs'
                                : 'text-slate-500 hover:text-slate-900 hover:bg-slate-900/[0.04]'"
                            class="inline-flex items-center justify-center gap-1.5 p-2 sm:px-3.5 sm:py-2 text-xs font-medium tracking-tight rounded-full transition-colors cursor-pointer">
                        <x-lucide-log-out class="w-3.5 h-3.5 sm:hidden pointer-events-none" />
                        <span class="hidden sm:inline">Sign Out</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}"
                   :class="hudDark
                       ? 'text-white/85 hover:text-white hover:bg-white/15 drop-shadow-xs'
                       : 'text-slate-600 hover:text-slate-950'"
                   class="px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs font-medium tracking-tight rounded-full transition-colors whitespace-nowrap shrink-0">
                    Sign In
                </a>
                <a href="{{ route('register') }}"
                   :class="hudDark
                       ? 'bg-white hover:bg-slate-100 text-slate-950'
                       : 'bg-slate-900 hover:bg-slate-800 text-white'"
                   class="px-3.5 sm:px-5 py-1.5 sm:py-2 text-xs font-medium tracking-tight rounded-full transition-all duration-200 whitespace-nowrap shrink-0">
                    Get Started
                </a>
            @endauth
        </div>
    </header>

    {{-- CENTER HERO: MONUMENTAL TIMER STAGE --}}
    <main class="flex-1 flex flex-col items-center justify-center px-4 sm:px-6 pt-4 pb-24 sm:py-6 z-10 text-center">

        {{-- Tactile Segmented Mode Switcher with Smooth Sliding Pill --}}
        <nav role="tablist"
             aria-label="Session Mode"
             :class="hudDark
                 ? 'bg-slate-950/45 backdrop-blur-md border-white/15'
                 : 'bg-white/75 backdrop-blur-md border-slate-900/[0.06]'"
             class="relative grid grid-cols-3 p-1 mb-7 sm:mb-10 rounded-full border w-full max-w-[340px] sm:max-w-[360px] select-none transition-colors duration-300">

            <span aria-hidden="true"
                  :class="{
                      'translate-x-0': sessionType === 'focus',
                      'translate-x-full': sessionType === 'short_break',
                      'translate-x-[200%]': sessionType === 'long_break'
                  }"
                  class="pointer-events-none absolute top-1 bottom-1 left-1 w-[calc((100%-0.5rem)/3)] rounded-full bg-white shadow-[0_1px_3px_rgba(15,23,42,0.12)] transition-transform duration-300 ease-in-out">
            </span>

            <button type="button" role="tab" :aria-selected="sessionType === 'focus'" @click="switchMode('focus')"
                    :class="sessionType === 'focus' ? 'text-slate-950' : (hudDark ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-slate-950')"
                    class="relative z-10 py-2 rounded-full text-sm font-medium tracking-tight transition-colors duration-300 ease-in-out cursor-pointer">
                Focus
            </button>
            <button type="button" role="tab" :aria-selected="sessionType === 'short_break'" @click="switchMode('short_break')"
                    :class="sessionType === 'short_break' ? 'text-slate-950' : (hudDark ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-slate-950')"
                    class="relative z-10 py-2 rounded-full text-sm font-medium tracking-tight transition-colors duration-300 ease-in-out cursor-pointer">
                Short Break
            </button>
            <button type="button" role="tab" :aria-selected="sessionType === 'long_break'" @click="switchMode('long_break')"
                    :class="sessionType === 'long_break' ? 'text-slate-950' : (hudDark ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-slate-950')"
                    class="relative z-10 py-2 rounded-full text-sm font-medium tracking-tight transition-colors duration-300 ease-in-out cursor-pointer">
                Long Break
            </button>
        </nav>

        {{-- Live Status Micro-Label --}}
        <div class="inline-flex items-center gap-2 mb-3">
            <span :class="isRunning ? 'bg-sky-400 animate-pulse' : (hudDark ? 'bg-white/70' : 'bg-slate-400')"
                  class="w-1.5 h-1.5 rounded-full transition-colors"></span>
            <p :class="hudDark ? 'text-white/85 drop-shadow-xs' : 'text-slate-600'"
               class="text-xs sm:text-sm tracking-[0.14em] sm:tracking-[0.18em] transition-colors"
               x-text="statusCaption"></p>
        </div>

        {{-- Monumental Swiss Clock with Smooth Mode-Switch Transition --}}
        <div class="font-semibold tracking-[-0.05em] select-none leading-[0.92] my-3 transition-all duration-300 ease-in-out"
             :class="[
                 isRunning ? 'scale-[1.01]' : 'scale-100',
                 timerSwitching ? 'opacity-0 translate-y-2 scale-[0.98]' : 'opacity-100 translate-y-0',
                 hudDark ? 'text-white drop-shadow-[0_4px_24px_rgba(15,23,42,0.4)]' : 'text-slate-900'
             ]"
             style="font-size: clamp(4.75rem, 19vw, 13rem); font-variant-numeric: tabular-nums;"
             x-text="formattedTime">
        </div>

        {{-- Subtle Session Counter Metadata + Inline Clear Button --}}
        <div :class="hudDark ? 'text-white/80 drop-shadow-xs' : 'text-slate-500'"
             class="relative z-30 mt-2 mb-9 flex items-center justify-center gap-2 text-sm font-normal tracking-tight transition-colors">
            <div>
                <span>Completed today: </span>
                <span :class="hudDark ? 'text-white' : 'text-slate-800'"
                      class="font-mono font-medium transition-colors"
                      x-text="completedFocusToday"></span>
                <span x-text="completedFocusToday === 1 ? ' session' : ' sessions'"></span>
            </div>

            <button type="button"
                    x-show="completedFocusToday > 0"
                    x-cloak
                    @click.stop="clearTodaySessions()"
                    :title="confirmClearSessions ? 'Click again to reset' : 'Reset today\'s sessions'"
                    :class="confirmClearSessions
                        ? 'px-2.5 h-7 bg-rose-500 text-white shadow-xs'
                        : (hudDark
                            ? 'w-7 h-7 bg-white/15 text-white/85 hover:text-white hover:bg-rose-500/80'
                            : 'w-7 h-7 bg-slate-900/[0.06] text-slate-600 hover:text-rose-600 hover:bg-rose-50')"
                    class="relative z-30 rounded-full inline-flex items-center justify-center gap-1 text-[11px] font-medium transition-all duration-200 cursor-pointer select-none shrink-0">
                <x-lucide-rotate-ccw class="w-3.5 h-3.5 shrink-0 pointer-events-none" />
                <span x-show="confirmClearSessions" x-transition.opacity.duration.150ms class="pointer-events-none">Reset?</span>
            </button>
        </div>

        {{-- Primary Timer Action Controls --}}
        <div class="flex items-center justify-center gap-3">
            {{-- Start Button --}}
            <button type="button"
                    x-show="!isRunning && !isPaused"
                    @click="startTimer()"
                    :class="hudDark
                        ? 'bg-white hover:bg-slate-100 text-slate-950 shadow-[0_10px_28px_-8px_rgba(0,0,0,0.45)]'
                        : 'bg-slate-950 hover:bg-slate-800 text-white shadow-[0_10px_28px_-8px_rgba(15,23,42,0.3)]'"
                    class="inline-flex items-center gap-2.5 px-8 py-3.5 rounded-full active:scale-[0.98] text-sm font-medium tracking-tight transition-all duration-200 cursor-pointer">
                <x-lucide-play class="w-4 h-4 stroke-none" ::class="hudDark ? 'fill-slate-950' : 'fill-white'" />
                <span x-text="sessionType === 'focus' ? 'Start Focus' : 'Start Break'"></span>
            </button>

            {{-- Pause & Reset Buttons (Running state) --}}
            <div x-show="isRunning" x-cloak class="flex items-center gap-2.5">
                <button type="button"
                        @click="pauseTimer()"
                        :class="hudDark
                            ? 'bg-white hover:bg-slate-100 text-slate-950 shadow-[0_8px_24px_-6px_rgba(0,0,0,0.4)]'
                            : 'bg-slate-950 hover:bg-slate-800 text-white shadow-[0_8px_24px_-6px_rgba(15,23,42,0.28)]'"
                        class="inline-flex items-center gap-2 px-7 py-3 rounded-full active:scale-[0.98] text-xs font-medium tracking-tight transition-all duration-200 cursor-pointer">
                    <x-lucide-pause class="w-3.5 h-3.5 stroke-none" ::class="hudDark ? 'fill-slate-950' : 'fill-white'" />
                    <span>Pause</span>
                </button>

                <button type="button"
                        @click="cancelTimer()"
                        :class="hudDark
                            ? 'bg-slate-950/55 hover:bg-slate-900/80 border-white/15 text-white'
                            : 'bg-white/85 hover:bg-white border-slate-900/[0.08] text-slate-600 hover:text-slate-950'"
                        class="inline-flex items-center gap-1.5 px-5 py-3 rounded-full backdrop-blur-md border text-xs font-medium tracking-tight transition-all duration-200 cursor-pointer">
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </button>
            </div>

            {{-- Resume & Reset Buttons (Paused state) --}}
            <div x-show="!isRunning && isPaused" x-cloak class="flex items-center gap-2.5">
                <button type="button"
                        @click="resumeTimer()"
                        :class="hudDark
                            ? 'bg-white hover:bg-sky-50 text-slate-950 shadow-[0_8px_24px_-6px_rgba(0,0,0,0.4)]'
                            : 'bg-slate-950 hover:bg-sky-600 text-white shadow-[0_8px_24px_-6px_rgba(15,23,42,0.28)]'"
                        class="inline-flex items-center gap-2 px-7 py-3 rounded-full active:scale-[0.98] text-xs font-medium tracking-tight transition-all duration-200 cursor-pointer">
                    <x-lucide-play class="w-3.5 h-3.5 stroke-none" ::class="hudDark ? 'fill-slate-950' : 'fill-white'" />
                    <span>Resume</span>
                </button>

                <button type="button"
                        @click="cancelTimer()"
                        :class="hudDark
                            ? 'bg-slate-950/55 hover:bg-slate-900/80 border-white/15 text-white'
                            : 'bg-white/85 hover:bg-white border-slate-900/[0.08] text-slate-600 hover:text-slate-950'"
                        class="inline-flex items-center gap-1.5 px-5 py-3 rounded-full backdrop-blur-md border text-xs font-medium tracking-tight transition-all duration-200 cursor-pointer">
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </button>
            </div>
        </div>
    </main>

    @include('pomodoro.partials.soundscape-drawer')
    @include('pomodoro.partials.coach-panel')

    {{-- MODAL KONFIRMASI PINDAH MODE SAAT FOCUS BERJALAN --}}
    <div x-show="pendingSwitchMode !== null"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak
         @keydown.escape.window="cancelModeSwitch()"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/35 backdrop-blur-sm">

        <div @click.outside="cancelModeSwitch()"
             x-show="pendingSwitchMode !== null"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="w-full max-w-sm bg-white/95 backdrop-blur-2xl rounded-3xl border border-slate-900/[0.08] shadow-[0_24px_60px_-15px_rgba(15,23,42,0.22)] p-6 text-center">

            {{-- Maskot Amo --}}
            <div class="mx-auto mb-4 w-14 h-14 justify-center shadow-2xs">
                <x-amo-mascot mood="calm" size="md" class="w-11 h-11 animate-bounce" style="animation-duration: 2.5s;" />
            </div>

            <h3 class="text-base font-semibold tracking-tight text-slate-950 mb-2"
                x-text="sessionType === 'focus'
                    ? 'Focus session is still running'
                    : (sessionType === 'short_break' ? 'Short break is still running' : 'Long break is still running')">
            </h3>
            <p class="text-xs text-slate-500 leading-relaxed mb-6">
                Switching to
                <span class="font-semibold text-slate-800"
                      x-text="pendingSwitchMode === 'focus'
                          ? 'Focus'
                          : (pendingSwitchMode === 'short_break' ? 'Short Break' : 'Long Break')"></span>
                now will reset your current
                <span x-text="sessionType === 'focus' ? 'focus session' : 'break'"></span>.
                Are you sure you want to switch?
            </p>

            <div class="flex items-center gap-2.5">
                <button type="button"
                        @click="cancelModeSwitch()"
                        class="flex-1 py-2.5 px-4 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-xs font-medium tracking-tight transition-colors cursor-pointer"
                        x-text="sessionType === 'focus' ? 'Keep Focusing' : 'Keep Resting'">
                </button>
                <button type="button"
                        @click="confirmModeSwitch()"
                        class="flex-1 py-2.5 px-4 rounded-full bg-slate-900/[0.05] hover:bg-rose-50 text-slate-700 hover:text-rose-600 text-xs font-medium tracking-tight transition-colors cursor-pointer">
                    Switch Mode
                </button>
            </div>
        </div>
    </div>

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