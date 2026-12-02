<div x-show="settingsOpen"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     x-cloak
     class="fixed inset-0 z-50 bg-slate-950/20 backdrop-blur-md flex items-center justify-center p-4">

    <div @click.outside="settingsOpen = false"
         x-show="settingsOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
         class="bg-white rounded-3xl border border-slate-200/80 shadow-[0_24px_64px_-16px_rgba(15,23,42,0.16)] max-w-[420px] w-full p-7">

        {{-- Header --}}
        <div class="flex items-start justify-between mb-6">
            <div>
                <h3 class="font-semibold text-xl tracking-tight text-slate-950">Timer Preferences</h3>
            </div>
            <button type="button" @click="settingsOpen = false"
                    class="w-8 h-8 -mr-1.5 -mt-1 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-900 text-xs transition-colors cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('pomodoro.settings.update') }}" @submit.prevent="savePreferences($event)"  class="space-y-6">
            @csrf
            @method('PUT')
            
            {{-- Error Alert --}}
                <div x-show="preferencesError" x-cloak
                    class="mb-3 px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200/80 text-xs text-rose-700"
                    x-text="preferencesError">
                </div>
                
            {{-- Duration Unified Segmented Grid (Tanpa Double Box) --}}
            <div>
                <span class="block text-md tracking-[0.18em] text-slate-400 mb-2.5">
                    Duration (Minutes)
                </span>
                <div class="grid grid-cols-3 divide-x divide-slate-200/80 rounded-2xl border border-slate-200/80 bg-slate-50/60 overflow-hidden">
                    <label class="block px-4 py-3.5 hover:bg-white focus-within:bg-white transition-colors cursor-text">
                        <span class="block text-sm font-medium text-slate-500 mb-1.5">Focus</span>
                        <input type="number" name="focus_duration" min="1" max="180" value="{{ $user->focus_duration }}" required
                               class="w-full !p-0 !border-0 !bg-transparent !shadow-none !ring-0 focus:!ring-0 focus:!outline-none text-xl font-mono font-semibold text-slate-950">
                    </label>

                    <label class="block px-4 py-3.5 hover:bg-white focus-within:bg-white transition-colors cursor-text">
                        <span class="block text-sm font-medium text-slate-500 mb-1.5">Short Break</span>
                        <input type="number" name="short_break_duration" min="1" max="60" value="{{ $user->short_break_duration }}" required
                               class="w-full !p-0 !border-0 !bg-transparent !shadow-none !ring-0 focus:!ring-0 focus:!outline-none text-xl font-mono font-semibold text-slate-950">
                    </label>

                    <label class="block px-4 py-3.5 hover:bg-white focus-within:bg-white transition-colors cursor-text">
                        <span class="block text-sm font-medium text-slate-500 mb-1.5">Long Break</span>
                        <input type="number" name="long_break_duration" min="1" max="120" value="{{ $user->long_break_duration }}" required
                               class="w-full !p-0 !border-0 !bg-transparent !shadow-none !ring-0 focus:!ring-0 focus:!outline-none text-xl font-mono font-semibold text-slate-950">
                    </label>
                </div>
            </div>

{{-- Completion Bell Sound Dropdown --}}
        <div class="pt-4 mt-4 border-t border-slate-900/[0.06] flex items-center justify-between gap-3">
            <div>
                <label for="bell_sound" class="block text-md font-medium text-slate-900">Completion Bell</label>
                <p class="text-sm text-slate-400">Suara penanda sesi selesai</p>
            </div>

            <div class="flex items-center gap-1.5">
                <select id="bell_sound"
                        :value="bellSound"
                        @change="setBellSound($event.target.value)"
                        class="text-xs font-medium text-slate-900 rounded-xl border-slate-900/[0.08] bg-slate-900/[0.03] hover:bg-slate-900/[0.05] focus:bg-white focus:border-slate-900/20 focus:ring-0 py-2 pl-3 pr-8 transition-colors cursor-pointer">
                    <option value="zen_chime">Zen Chime</option>
                    <option value="soft_bell">Soft Bell</option>
                    <option value="water_drop">Amo Drop</option>
                    <option value="digital_pulse">Digital Pulse</option>
                    <option value="none">Mute (Silent)</option>
                </select>

                <button type="button"
                        @click="playBellNotification()"
                        title="Preview Bell"
                        class="w-8 h-8 rounded-xl bg-slate-900/[0.04] hover:bg-slate-950 text-slate-700 hover:text-white flex items-center justify-center text-xs transition-colors cursor-pointer shrink-0">
                    ♪
                </button>
            </div>
        </div>

            {{-- Clean Hairline Rows --}}
            <div class="divide-y divide-slate-100 border-y border-slate-100">
                {{-- Long Break Interval --}}
                <div class="py-4 flex items-center justify-between gap-4">
                    <div>
                        <label for="long_break_interval" class="block text-md font-medium text-slate-900">Long Break Interval</label>
                        <span class="text-sm text-slate-400">Sessions before long break</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80 focus-within:border-slate-900 focus-within:bg-white transition-colors">
                        <input id="long_break_interval" type="number" name="long_break_interval" min="1" max="12" value="{{ $user->long_break_interval }}" required
                               class="w-11 !p-0 !border-0 !bg-transparent !shadow-none !ring-0 focus:!ring-0 focus:!outline-none text-center text-base font-mono font-semibold text-slate-950">
                        <span class="text-xs font-mono text-slate-400">×</span>
                    </div>
                </div>

                {{-- Auto-start Breaks (Modern Toggle Switch) --}}
                <label class="py-3.5 flex items-center justify-between gap-4 cursor-pointer group">
                    <div>
                        <span class="block text-md font-medium text-slate-900 group-hover:text-sky-600 transition-colors">Auto-start Breaks</span>
                        <span class="text-sm text-slate-400">Begin rest immediately after focus</span>
                    </div>
                    <span class="relative inline-flex items-center shrink-0">
                        <input type="checkbox" name="auto_start_breaks" value="1" {{ $user->auto_start_breaks ? 'checked' : '' }}
                               class="sr-only peer">
                        <span class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-slate-950 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></span>
                    </span>
                </label>

                {{-- Auto-start Focus (Modern Toggle Switch) --}}
                <label class="py-3.5 flex items-center justify-between gap-4 cursor-pointer group">
                    <div>
                        <span class="block text-md font-medium text-slate-900 group-hover:text-sky-600 transition-colors">Auto-start Focus</span>
                        <span class="text-sm text-slate-400">Resume next session after break</span>
                    </div>
                    <span class="relative inline-flex items-center shrink-0">
                        <input type="checkbox" name="auto_start_pomodoros" value="1" {{ $user->auto_start_pomodoros ? 'checked' : '' }}
                               class="sr-only peer">
                        <span class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-slate-950 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></span>
                    </span>
                </label>
            </div>

            {{-- Footer Actions --}}
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button"
                        @click="showSettings = false"
                        class="px-4 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                    :disabled="preferencesSaving"
                    x-text="preferencesSaving ? 'Saving...' : 'Save Changes'"
                        class="px-4 py-2 rounded-xl bg-slate-950 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-medium transition-colors cursor-pointer">
                </button>
            </div>
        </form>
    </div>
</div>