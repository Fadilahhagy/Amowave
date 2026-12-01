<div x-show="settingsOpen" x-cloak
     class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-2xs flex items-center justify-center p-4">
    <div @click.outside="settingsOpen = false" class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-base text-slate-900">Pengaturan Siklus Pomodoro</h3>
            <button type="button" @click="settingsOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="{{ route('pomodoro.settings.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Focus (mnt)</label>
                    <input type="number" name="focus_duration" min="1" max="180" value="{{ $user->focus_duration }}" required
                           class="w-full text-sm rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Short Break</label>
                    <input type="number" name="short_break_duration" min="1" max="60" value="{{ $user->short_break_duration }}" required
                           class="w-full text-sm rounded-xl border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Long Break</label>
                    <input type="number" name="long_break_duration" min="1" max="120" value="{{ $user->long_break_duration }}" required
                           class="w-full text-sm rounded-xl border-slate-200">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Interval Long Break (jumlah Pomodoro)</label>
                <input type="number" name="long_break_interval" min="1" max="12" value="{{ $user->long_break_interval }}" required
                       class="w-full text-sm rounded-xl border-slate-200">
            </div>

            <div class="space-y-2 text-xs text-slate-700">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="auto_start_breaks" value="1" {{ $user->auto_start_breaks ? 'checked' : '' }}
                           class="rounded border-slate-300 text-[#0284C7] focus:ring-[#0EA5E9]">
                    <span>Otomatis mulai waktu istirahat setelah sesi fokus selesai</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="auto_start_pomodoros" value="1" {{ $user->auto_start_pomodoros ? 'checked' : '' }}
                           class="rounded border-slate-300 text-[#0284C7] focus:ring-[#0EA5E9]">
                    <span>Otomatis mulai sesi fokus berikutnya setelah istirahat selesai</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="settingsOpen = false"
                        class="px-4 py-2 text-xs font-semibold rounded-xl border border-slate-200 text-slate-600 cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 text-xs font-semibold rounded-xl bg-[#0284C7] hover:bg-[#0EA5E9] text-white cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>