{{-- FLOATING PANEL: AMO AI COACH --}}
<div x-show="activeDrawer === 'coach'"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
     x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
     x-cloak
     class="fixed bottom-24 right-6 w-[380px] max-w-[calc(100vw-2.5rem)] bg-white/95 backdrop-blur-2xl rounded-3xl border border-slate-900/[0.08] shadow-[0_24px_60px_-15px_rgba(15,23,42,0.18)] p-5 z-30 flex flex-col max-h-[66vh]">

    {{-- Panel Header --}}
    <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-slate-900/[0.06]">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-full bg-sky-50 border border-sky-200/70 flex items-center justify-center">
                <x-amo-mascot mood="calm" size="sm" class="w-6 h-6" />
            </div>
            <div>
                <h3 class="font-semibold text-sm tracking-tight text-slate-900">Amo</h3>
                <p class="text-[11px] text-slate-400">Focus & pacing guide</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            {{-- Two-Step Inline Clear Chat Button --}}
            <button type="button"
                    x-show="coachMessages.length > 0"
                    @click="clearCoachChat()"
                    :disabled="coachClearing"
                    :title="confirmClearChat ? 'Click again to confirm' : 'Clear chat'"
                    :class="confirmClearChat
                        ? 'px-2.5 h-7 bg-rose-500 text-white shadow-sm shadow-rose-500/20'
                        : 'w-7 h-7 text-slate-400 hover:text-rose-600 hover:bg-rose-50'"
                    class="rounded-full inline-flex items-center justify-center gap-1 text-[11px] font-medium transition-all duration-200 cursor-pointer disabled:opacity-40">
                <x-lucide-trash-2 class="w-3.5 h-3.5 shrink-0 pointer-events-none" />
                <span x-show="confirmClearChat" x-transition.opacity.duration.150ms class="pointer-events-none">Clear?</span>
            </button>

            {{-- Minimize Drawer Button --}}
            <button type="button"
                    @click="activeDrawer = null; confirmClearChat = false"
                    title="Minimize"
                    class="w-7 h-7 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-800 transition-colors cursor-pointer">
                <x-lucide-chevron-down class="w-4 h-4" />
            </button>
        </div>
    </div>

    {{-- Chat Feed --}}
    <div x-ref="coachFeed" class="flex-1 overflow-y-auto flex flex-col gap-2.5 mb-3.5 pr-1 min-h-[190px]">
        <template x-if="!coachMessages.length">
            <div class="flex justify-start w-full">
                <div class="w-fit max-w-[85%] p-3.5 rounded-2xl rounded-bl-sm bg-slate-50 border border-slate-900/[0.05] text-xs text-slate-600 leading-relaxed">
                    Hii~ I'm Amo. Ask me for a quick focus reset, session breakdown, or a gentle nudge to stay on track.
                </div>
            </div>
        </template>

        <template x-for="msg in coachMessages" :key="msg.id">
            <div class="flex w-full" :class="msg.role === 'user' ? 'justify-end' : 'justify-start'">
                <div class="w-fit px-4 py-2.5 text-xs leading-relaxed space-y-2"
                     :class="msg.role === 'user'
                        ? 'max-w-[78%] bg-slate-900 text-white rounded-2xl rounded-br-sm'
                        : 'max-w-[85%] bg-slate-50 text-slate-700 border border-slate-900/[0.05] rounded-2xl rounded-bl-sm'">

                    {{-- Plain Text for User, Formatted Markdown for Amo --}}
                    <template x-if="msg.role === 'user'">
                        <p class="whitespace-pre-line" x-text="msg.content"></p>
                    </template>
                    <template x-if="msg.role !== 'user'">
                        <div class="whitespace-pre-line space-y-1" x-html="formatCoachMessage(msg.content)"></div>
                    </template>

                    {{-- Structured Subtasks Breakdown --}}
                    <template x-if="msg.structured_payload && msg.structured_payload.subtasks && msg.structured_payload.subtasks.length">
                        <div class="pt-2 border-t border-slate-200/80 space-y-1.5">
                            <ul class="space-y-1">
                                <template x-for="(sub, idx) in msg.structured_payload.subtasks" :key="idx">
                                    <li class="flex items-center justify-between gap-2 bg-white px-2.5 py-1.5 rounded-xl border border-slate-200/70 text-slate-700">
                                        <span x-text="sub.title"></span>
                                        <span class="text-[10px] font-mono font-semibold text-sky-600 shrink-0"
                                              x-text="sub.estimated_pomodoros + ' pom'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <div x-show="coachLoading" x-cloak class="flex justify-start w-full">
            <div class="w-fit max-w-[85%] px-3.5 py-2.5 rounded-2xl rounded-bl-sm bg-sky-50/70 border border-sky-100 text-xs text-sky-700">
                Amo is thinking...
            </div>
        </div>
    </div>

    {{-- Chat Input --}}
    <form @submit.prevent="sendCoachMessage()" class="flex items-center gap-2">
        <input type="text"
               x-model="coachPrompt"
               :disabled="coachLoading"
               placeholder="Ask Amo anything..."
               class="flex-1 text-xs rounded-full border border-slate-900/[0.08] bg-slate-900/[0.03] py-2.5 px-4 text-slate-900 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
        <button type="submit"
                :disabled="coachLoading"
                title="Send message"
                class="w-9 h-9 rounded-full bg-slate-950 hover:bg-sky-600 disabled:opacity-40 text-white inline-flex items-center justify-center shrink-0 transition-colors cursor-pointer">
            <x-lucide-send-horizontal x-show="!coachLoading" class="w-3.5 h-3.5 pointer-events-none" />
            <span x-show="coachLoading" x-cloak class="text-xs font-mono">...</span>
        </button>
    </form>
</div>

{{-- AMO FLOATING MASCOT + EDITORIAL BUBBLE --}}
<div class="fixed bottom-6 right-6 z-40 flex flex-col items-end gap-2.5 select-none">
    <div x-show="amoBubbleVisible && activeDrawer !== 'coach'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         x-cloak
         class="relative max-w-[260px] bg-white/95 backdrop-blur-xl border border-slate-900/[0.08] shadow-[0_16px_40px_-12px_rgba(15,23,42,0.14)] rounded-2xl rounded-br-sm px-4 py-3 text-left">
        <button type="button"
                @click="amoBubbleVisible = false"
                title="Dismiss"
                class="absolute top-2 right-2 w-5 h-5 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-700 transition-colors cursor-pointer">
            <x-lucide-x class="w-3 h-3" />
        </button>
        <p class="text-[10px] font-mono uppercase tracking-[0.14em] text-sky-600 mb-1">Amo</p>
        <p class="text-xs text-slate-700 leading-relaxed pr-4" x-text="amoBubbleText"></p>
    </div>

    {{-- Single Persistent Amo Mascot (Seamless expression cross-fade without resetting float/blink) --}}
    <button type="button"
            @click="handleAmoClick()"
            title="Chat with Amo"
            class="group relative p-1 bg-transparent border-0 shadow-none focus:outline-none transition-transform duration-300 hover:scale-105 cursor-pointer">
        <x-amo-mascot size="sm" ::data-mood="amoMood" />
    </button>
</div>