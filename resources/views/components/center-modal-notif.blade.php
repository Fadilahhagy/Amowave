@php
    $flashRaw = session('status') ?? session('success') ?? session('error');
    $flashMessage = is_string($flashRaw) ? trim($flashRaw) : '';
    $flashIsError = session()->has('error') && $flashMessage !== '';
@endphp

<div
    x-data="{
        open: @js($flashMessage !== ''),
        message: @js($flashMessage),
        isError: @js($flashIsError),
        timer: null,
        trigger(msg, error = false) {
            if (!msg || typeof msg !== 'string' || !msg.trim()) return;
            this.message = msg.trim();
            this.isError = error;
            this.open = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.open = false, 2400);
        }
    }"
    x-init="
        window.showNotif = (msg, error = false) => trigger(msg, error);
        if (open) { timer = setTimeout(() => open = false, 2400); }
    "
    x-show="open && message.length > 0"
    x-transition.opacity.duration.200ms
    style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm"
>
    <div
        @click.away="open = false"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-90 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        style="max-width: 320px;"
        class="w-full rounded-3xl border border-slate-200/90 bg-white p-6 text-center shadow-2xl"
    >
        <div
            class="mx-auto mb-3.5 flex h-12 w-12 items-center justify-center rounded-2xl border"
            :class="isError ? 'bg-rose-50 text-rose-500 border-rose-200/80' : 'bg-sky-50 text-[#0284C7] border-sky-200/80'"
        >
            <template x-if="!isError">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </template>
            <template x-if="isError">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </template>
        </div>

        <h3 class="text-base font-bold tracking-tight text-slate-900" x-text="isError ? 'Error' : 'Success'"></h3>
        <p class="mt-1 text-xs leading-relaxed text-slate-500" x-text="message"></p>

        <button
            @click="open = false"
            type="button"
            class="mt-5 w-full rounded-full bg-[#0284C7] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#0EA5E9] cursor-pointer"
        >
            Okay
        </button>
    </div>
</div>