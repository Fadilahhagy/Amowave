<section class="col-span-12 lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-5 flex flex-col gap-4 shadow-2xs">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-semibold text-base text-slate-900">Focus Tasks</h2>
            <p class="text-xs text-slate-500">Pilih tugas aktif sebelum mulai sesi fokus</p>
        </div>
        <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-[#F8FAFC] text-slate-600 border border-slate-200/70">
            {{ $tasks->count() }} tugas
        </span>
    </div>

    <form method="POST" action="{{ route('tasks.store') }}" class="flex gap-2">
        @csrf
        <input type="text" name="title" required placeholder="Tambah tugas fokus baru..."
               class="flex-1 text-sm rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9] focus:ring-[#0EA5E9]/20">
        <input type="number" name="estimated_pomodoros" min="1" max="20" value="1" title="Estimasi Pomodoro"
               class="w-16 text-sm text-center rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9] focus:ring-[#0EA5E9]/20">
        <button type="submit"
                class="px-3.5 py-2 rounded-xl bg-[#0284C7] hover:bg-[#0EA5E9] text-white text-sm font-semibold transition cursor-pointer">
            +
        </button>
    </form>

    <div class="space-y-3 overflow-y-auto max-h-[620px] pr-1">
        @forelse ($tasks as $task)
            <div class="rounded-xl border transition p-3.5 {{ $task->is_completed ? 'bg-slate-50/70 border-slate-200/60 opacity-75' : 'bg-white border-slate-200/90 hover:border-sky-300' }}"
                 :class="selectedTaskId === {{ $task->id }} ? 'ring-2 ring-[#0EA5E9]/40 border-[#0284C7]' : ''">

                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 flex-1 min-w-0">
                        <form method="POST" action="{{ route('tasks.update', $task) }}" class="mt-0.5">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_completed" value="{{ $task->is_completed ? 0 : 1 }}">
                            <button type="submit"
                                    class="w-5 h-5 rounded-md border flex items-center justify-center text-xs transition cursor-pointer {{ $task->is_completed ? 'bg-[#0284C7] border-[#0284C7] text-white' : 'border-slate-300 hover:border-[#0284C7]' }}">
                                @if ($task->is_completed) ✓ @endif
                            </button>
                        </form>

                        <button type="button" @click="selectedTaskId = {{ $task->id }}" class="text-left flex-1 min-w-0 cursor-pointer">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-sm font-semibold truncate {{ $task->is_completed ? 'line-through text-slate-400' : 'text-slate-800' }}">
                                    {{ $task->title }}
                                </span>
                                @if ($task->is_ai_generated)
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-sky-50 text-[#0284C7] border border-sky-200">
                                        AI
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Pomodoro: <span class="font-semibold text-slate-700">{{ $task->completed_pomodoros }}/{{ $task->estimated_pomodoros }}</span>
                            </div>
                        </button>
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button"
                                @click="prefillBreakdown(@js($task->title), {{ $task->id }})"
                                title="Pecah tugas dengan Amo AI"
                                class="px-2 py-1 text-[11px] font-medium rounded-lg bg-sky-50 text-[#0284C7] hover:bg-sky-100 transition cursor-pointer">
                            Pecah
                        </button>
                        <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-1.5 py-1 text-xs text-slate-400 hover:text-rose-600 cursor-pointer">✕</button>
                        </form>
                    </div>
                </div>

                @if ($task->subtasks->isNotEmpty())
                    <div class="mt-3 pl-6 space-y-1.5 border-l-2 border-sky-100">
                        @foreach ($task->subtasks as $sub)
                            <div class="flex items-center justify-between text-xs py-1">
                                <form method="POST" action="{{ route('tasks.update', $sub) }}" class="flex items-center gap-2 flex-1 min-w-0">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_completed" value="{{ $sub->is_completed ? 0 : 1 }}">
                                    <button type="submit"
                                            class="w-4 h-4 rounded border flex items-center justify-center shrink-0 cursor-pointer {{ $sub->is_completed ? 'bg-[#0EA5E9] border-[#0EA5E9] text-white' : 'border-slate-300' }}">
                                        @if ($sub->is_completed) ✓ @endif
                                    </button>
                                    <span class="truncate {{ $sub->is_completed ? 'line-through text-slate-400' : 'text-slate-700' }}">
                                        {{ $sub->title }}
                                    </span>
                                </form>
                                <span class="text-[11px] text-slate-400 ml-2 shrink-0">
                                    {{ $sub->completed_pomodoros }}/{{ $sub->estimated_pomodoros }}p
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('tasks.store') }}" class="mt-2.5 pl-6 flex gap-1.5">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $task->id }}">
                    <input type="text" name="title" required placeholder="+ Sub-task..."
                           class="flex-1 text-xs py-1 px-2.5 rounded-lg border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9]">
                    <button type="submit" class="px-2.5 py-1 text-xs font-medium rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer">
                        Add
                    </button>
                </form>
            </div>
        @empty
            <div class="text-center py-12 px-4 rounded-xl bg-[#F8FAFC] border border-dashed border-slate-200">
                <p class="text-sm font-medium text-slate-600">Belum ada tugas hari ini</p>
                <p class="text-xs text-slate-400 mt-1">Tambahkan tugas di atas atau minta Amo memecah target besarmu.</p>
            </div>
        @endforelse
    </div>
</section>