@props([
    'mood' => 'calm', // calm | locked-in | rest | celebrate
    'size' => 'md',   // sm | md | lg | xl
    'animated' => true,
])

@php
    $dimensions = match ($size) {
        'sm' => 'w-12 h-12',
        'lg' => 'w-28 h-28',
        'xl' => 'w-32 h-32',
        default => 'w-20 h-20',
    };
@endphp

@once
    <style>
        @keyframes amoSmoothFloat {
            0%, 100% {
                transform: translateY(0px) scale(1);
            }
            50% {
                transform: translateY(-4.5px) scale(1.018);
            }
        }
        @keyframes amoDropletPulse {
            0%, 100% {
                opacity: 0.45;
                transform: translateY(0px) scale(0.92);
            }
            50% {
                opacity: 0.95;
                transform: translateY(-2.5px) scale(1.12);
            }
        }
        .amo-float-smooth {
            animation: amoSmoothFloat 4.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
            will-change: transform;
        }
        .amo-drop-1 {
            animation: amoDropletPulse 3.4s ease-in-out infinite;
            transform-origin: center;
        }
        .amo-drop-2 {
            animation: amoDropletPulse 3.9s ease-in-out 1.2s infinite;
            transform-origin: center;
        }
        /* Kawaii cross-fade layer for facial expressions */
        .amo-face-layer {
            transition: opacity 0.32s cubic-bezier(0.4, 0, 0.2, 1),
                        transform 0.32s cubic-bezier(0.4, 0, 0.2, 1);
            transform-origin: 60px 72px;
        }
        .amo-face-active {
            opacity: 1;
            transform: scale(1) translateY(0px);
        }
        .amo-face-hidden {
            opacity: 0;
            transform: scale(0.92) translateY(1.5px);
            pointer-events: none;
        }
    </style>
@endonce

<div
    x-data="{
        currentMood: @js($mood),
        isBlinking: false,
        blinkTimeout: null,
        init() {
            if (this.$el.dataset.mood) {
                this.currentMood = this.$el.dataset.mood;
            }
            const observer = new MutationObserver(() => {
                if (this.$el.dataset.mood && this.$el.dataset.mood !== this.currentMood) {
                    this.currentMood = this.$el.dataset.mood;
                }
            });
            observer.observe(this.$el, { attributes: true, attributeFilter: ['data-mood'] });

            this.scheduleBlink();
        },
        blinkOnce() {
            this.isBlinking = true;
            setTimeout(() => { this.isBlinking = false; }, 135);
        },
        scheduleBlink() {
            const nextDelay = Math.floor(Math.random() * 2400) + 2800;
            this.blinkTimeout = setTimeout(() => {
                this.blinkOnce();
                if (Math.random() < 0.22) {
                    setTimeout(() => this.blinkOnce(), 260);
                }
                this.scheduleBlink();
            }, nextDelay);
        }
    }"
    data-mood="{{ $mood }}"
    {{ $attributes->merge(['class' => "inline-flex items-center justify-center select-none {$dimensions}"]) }}
>
    <svg viewBox="0 0 120 120"
         fill="none"
         xmlns="http://www.w3.org/2000/svg"
         class="w-full h-full overflow-visible drop-shadow-[0_6px_14px_rgba(14,165,233,0.18)] {{ $animated ? 'amo-float-smooth' : '' }}">

        <!-- Ambient water droplets around Amo -->
        <circle cx="22" cy="30" r="4" fill="#7DD3FC" class="{{ $animated ? 'amo-drop-1' : '' }}" />
        <circle cx="98" cy="26" r="3" fill="#38BDF8" class="{{ $animated ? 'amo-drop-2' : '' }}" />

        <!-- Celebration sparkles (cross-fade) -->
        <g class="amo-face-layer" :class="currentMood === 'celebrate' ? 'amo-face-active' : 'amo-face-hidden'">
            <path d="M18 68L24 64L22 71Z" fill="#0EA5E9" />
            <path d="M102 64L96 60L98 67Z" fill="#0284C7" />
        </g>

        <!-- Persistent Amo water-drop body -->
        <path d="M60 16C60 16 94 52 94 76C94 94.8823 78.7777 108 60 108C41.2223 108 26 94.8823 26 76C26 52 60 16 60 16Z"
              fill="url(#amoWaveGrad)" stroke="#0284C7" stroke-width="2.5" />

        <!-- Top-left water gloss highlight -->
        <path d="M41 56C39 63 39 71 42 78" stroke="#E0F2FE" stroke-width="4" stroke-linecap="round" opacity="0.85" />

        <!-- Subtle kawaii blush cheeks (always present, softens/brightens by mood) -->
        <circle cx="37" cy="76" r="4.2"
                :fill="currentMood === 'celebrate' ? '#F472B6' : '#BAE6FD'"
                :opacity="currentMood === 'celebrate' ? '0.52' : '0.45'"
                style="transition: fill 0.35s ease, opacity 0.35s ease;" />
        <circle cx="83" cy="76" r="4.2"
                :fill="currentMood === 'celebrate' ? '#F472B6' : '#BAE6FD'"
                :opacity="currentMood === 'celebrate' ? '0.52' : '0.45'"
                style="transition: fill 0.35s ease, opacity 0.35s ease;" />

        <!-- Expression 1: LOCKED-IN (Focused) -->
        <g class="amo-face-layer" :class="currentMood === 'locked-in' ? 'amo-face-active' : 'amo-face-hidden'">
            <path d="M39 60L51 64" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <path d="M81 60L69 64" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />

            <g :style="isBlinking ? 'opacity: 0' : 'opacity: 1'">
                <circle cx="46" cy="69" r="4.2" fill="#0C4A6E" />
                <circle cx="74" cy="69" r="4.2" fill="#0C4A6E" />
                <circle cx="47.5" cy="67.5" r="1.4" fill="#FFFFFF" />
                <circle cx="75.5" cy="67.5" r="1.4" fill="#FFFFFF" />
            </g>
            <g :style="isBlinking ? 'opacity: 1' : 'opacity: 0'">
                <path d="M41 69H51" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
                <path d="M69 69H79" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
            </g>

            <path d="M54 81H66" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
        </g>

        <!-- Expression 2: REST (Relaxed break) -->
        <g class="amo-face-layer" :class="currentMood === 'rest' ? 'amo-face-active' : 'amo-face-hidden'">
            <path d="M40 69C43 73 49 73 52 69" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
            <path d="M68 69C71 73 77 73 80 69" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
            <circle cx="60" cy="80" r="3.2" fill="#0284C7" opacity="0.75" />
        </g>

        <!-- Expression 3: CELEBRATE (Happy cheer) -->
        <g class="amo-face-layer" :class="currentMood === 'celebrate' ? 'amo-face-active' : 'amo-face-hidden'">
            <path d="M40 70C43 65 49 65 52 70" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <path d="M68 70C71 65 77 65 80 70" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <path d="M50 79C54 86 66 86 70 79" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
        </g>

        <!-- Expression 4: CALM (Default gentle smile) -->
        <g class="amo-face-layer" :class="!['locked-in', 'rest', 'celebrate'].includes(currentMood) ? 'amo-face-active' : 'amo-face-hidden'">
            <g :style="isBlinking ? 'opacity: 0' : 'opacity: 1'">
                <circle cx="46" cy="68" r="4.5" fill="#0C4A6E" />
                <circle cx="74" cy="68" r="4.5" fill="#0C4A6E" />
                <circle cx="47.5" cy="66.5" r="1.5" fill="#FFFFFF" />
                <circle cx="75.5" cy="66.5" r="1.5" fill="#FFFFFF" />
            </g>
            <g :style="isBlinking ? 'opacity: 1' : 'opacity: 0'">
                <path d="M41 68.5C43.5 71 48.5 71 51 68.5" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
                <path d="M69 68.5C71.5 71 76.5 71 79 68.5" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
            </g>

            <path d="M53 79C56 83.5 64 83.5 67 79" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
        </g>

        <defs>
            <linearGradient id="amoWaveGrad" x1="60" y1="16" x2="60" y2="108" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#38BDF8" />
                <stop offset="65%" stop-color="#0EA5E9" />
                <stop offset="100%" stop-color="#0284C7" />
            </linearGradient>
        </defs>
    </svg>
</div>