@php
    $message = session('status') ?? session('success') ?? session('error');
    $isError = session()->has('error');
@endphp

@if ($message)
    <div
        x-data="{
            show: false,
            progress: 100,
            duration: 3500,
            init() {
                setTimeout(() => this.show = true, 50);
                const interval = 30;
                const step = (interval / this.duration) * 100;
                const timer = setInterval(() => {
                    this.progress -= step;
                    if (this.progress <= 0) {
                        clearInterval(timer);
                        this.show = false;
                    }
                }, interval);
            }
        }"
        x-show="show"
        x-transition:enter="transform ease-out duration-300 transition"
        x-transition:enter-start="translate-y-4 opacity-0 sm:translate-y-0 sm:translate-x-4 scale-95"
        x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        style="display: none;"
        class="fixed top-5 right-5 z-50 w-full max-w-sm overflow-hidden rounded-2xl border border-zinc-800 bg-zinc-900/95 text-zinc-100 shadow-2xl shadow-black/50 backdrop-blur-md"
        role="alert"
    >
        <div class="p-4 flex items-start gap-3.5">
            <!-- Icon Status -->
            @if ($isError)
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-500/15 text-rose-400 border border-rose-500/20">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
            @else
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-500/15 text-indigo-400 border border-indigo-500/20">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            @endif

            <!-- Teks Notifikasi -->
            <div class="flex-1 pt-0.5">
                <p class="text-sm font-semibold tracking-tight text-white">
                    {{ $isError ? 'Terjadi Kesalahan' : 'Berhasil' }}
                </p>
                <p class="mt-0.5 text-xs leading-relaxed text-zinc-400">
                    {{ $message }}
                </p>
            </div>

            <!-- Tombol Tutup -->
            <button
                @click="show = false"
                type="button"
                class="rounded-lg p-1 text-zinc-500 transition hover:bg-zinc-800 hover:text-zinc-300"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Animated Progress Bar -->
        <div class="h-1 w-full bg-zinc-800">
            <div
                class="h-full transition-all duration-75 ease-linear {{ $isError ? 'bg-rose-500' : 'bg-indigo-500' }}"
                :style="`width: ${progress}%`"
            ></div>
        </div>
    </div>
@endif