<section class="col-span-12 lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-5 flex flex-col justify-between shadow-2xs min-h-[640px]">
    <div class="flex flex-col gap-4 flex-1 min-h-0">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <x-amo-mascot ::mood="amoMood" size="sm" />
                <div>
                    <h2 class="font-semibold text-base text-slate-900">Amo AI Focus Coach</h2>
                    <p class="text-xs text-slate-500">Teman diskusi fokus & pemecah tugas</p>
                </div>
            </div>

            <div class="inline-flex p-1 rounded-xl bg-[#F8FAFC] border border-slate-200/80 text-xs">
                <button type="button" @click="coachTab = 'daily_coach'"
                        :class="coachTab === 'daily_coach' ? 'bg-white text-[#0284C7] font-semibold shadow-2xs' : 'text-slate-500'"
                        class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                    Coach
                </button>
                <button type="button" @click="coachTab = 'task_breakdown'"
                        :class="coachTab === 'task_breakdown' ? 'bg-white text-[#0284C7] font-semibold shadow-2xs' : 'text-slate-500'"
                        class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                    Pecah Tugas
                </button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto space-y-3 max-h-[420px] pr-1">
            <template x-for="msg in coachMessages" :key="msg.id">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="msg.role === 'user'
                            ? 'bg-[#0284C7] text-white rounded-2xl rounded-br-sm max-w-[85%]'
                            : 'bg-[#F8FAFC] text-slate-800 border border-slate-200/80 rounded-2xl rounded-bl-sm max-w-[90%]'"
                         class="px-3.5 py-2.5 text-xs leading-relaxed space-y-2">
                        <p class="whitespace-pre-line" x-text="msg.content"></p>

                        <template x-if="msg.structured_payload && msg.structured_payload.subtasks && msg.structured_payload.subtasks.length">
                            <div class="pt-2 border-t border-slate-200/80 space-y-1.5">
                                <ul class="space-y-1">
                                    <template x-for="(sub, idx) in msg.structured_payload.subtasks" :key="idx">
                                        <li class="flex items-center justify-between gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200/70 text-slate-700">
                                            <span x-text="sub.title"></span>
                                            <span class="text-[10px] font-semibold text-[#0284C7] shrink-0"
                                                  x-text="sub.estimated_pomodoros + ' pom'"></span>
                                        </li>
                                    </template>
                                </ul>
                                <button type="button"
                                        @click="importSubtasks(msg)"
                                        class="w-full py-1.5 px-3 rounded-lg bg-[#0284C7] hover:bg-[#0EA5E9] text-white font-semibold transition cursor-pointer">
                                    + Masukkan ke Focus Tasks
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <form x-show="coachTab === 'daily_coach'" @submit.prevent="sendCoachMessage()" class="pt-3 border-t border-slate-100 flex gap-2">
        <input type="text" x-model="coachPrompt" :disabled="coachLoading"
               placeholder="Ceritakan target atau kendala fokusmu hari ini..."
               class="flex-1 text-xs rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9]">
        <button type="submit" :disabled="coachLoading"
                class="px-4 py-2 rounded-xl bg-[#0284C7] hover:bg-[#0EA5E9] disabled:opacity-50 text-white text-xs font-semibold transition cursor-pointer">
            <span x-text="coachLoading ? '...' : 'Kirim'"></span>
        </button>
    </form>

    <form x-show="coachTab === 'task_breakdown'" @submit.prevent="requestBreakdown()" class="pt-3 border-t border-slate-100 space-y-2">
        <input type="text" x-model="breakdownTitle" required
               placeholder="Nama tugas besar (mis. Bikin Modul Auth Laravel)"
               class="w-full text-xs rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9]">
        <div class="flex gap-2">
            <input type="text" x-model="breakdownDesc"
                   placeholder="Catatan tambahan (opsional)"
                   class="flex-1 text-xs rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9]">
            <button type="submit" :disabled="coachLoading"
                    class="px-4 py-2 rounded-xl bg-[#0284C7] hover:bg-[#0EA5E9] disabled:opacity-50 text-white text-xs font-semibold transition cursor-pointer">
                <span x-text="coachLoading ? '...' : 'Pecah'"></span>
            </button>
        </div>
    </form>
</section>