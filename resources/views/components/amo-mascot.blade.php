@props([
    'mood' => 'calm', // calm | locked-in | rest | celebrate
    'size' => 'md',   // sm | md | lg
])

@php
    $dimensions = match ($size) {
        'sm' => 'w-11 h-11',
        'lg' => 'w-24 h-24',
        default => 'w-16 h-16',
    };
@endphp

<div {{ $attributes->merge(['class' => "inline-flex items-center justify-center select-none {$dimensions}"]) }}>
    <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full drop-shadow-sm">
        <!-- Percikan air kecil di sekitar Amo -->
        <circle cx="22" cy="30" r="4" fill="#7DD3FC" opacity="0.8" />
        <circle cx="98" cy="26" r="3" fill="#38BDF8" opacity="0.7" />
        @if ($mood === 'celebrate')
            <path d="M18 68L24 64L22 71Z" fill="#0EA5E9" />
            <path d="M102 64L96 60L98 67Z" fill="#0284C7" />
        @endif

        <!-- Badan utama Amo (tetesan air / ombak membulat) -->
        <path d="M60 16C60 16 94 52 94 76C94 94.8823 78.7777 108 60 108C41.2223 108 26 94.8823 26 76C26 52 60 16 60 16Z"
              fill="url(#amoWaveGrad)" stroke="#0284C7" stroke-width="2.5" />

        <!-- Kilau air di sisi kiri atas -->
        <path d="M41 56C39 63 39 71 42 78" stroke="#E0F2FE" stroke-width="4" stroke-linecap="round" opacity="0.85" />

        <!-- Ekspresi mata & mulut berdasarkan mood -->
        @if ($mood === 'locked-in')
            <!-- Fokus penuh: alis tegas & mata tajam -->
            <path d="M39 60L51 64" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <path d="M81 60L69 64" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <circle cx="46" cy="69" r="4.2" fill="#0C4A6E" />
            <circle cx="74" cy="69" r="4.2" fill="#0C4A6E" />
            <circle cx="47.5" cy="67.5" r="1.4" fill="#FFFFFF" />
            <circle cx="75.5" cy="67.5" r="1.4" fill="#FFFFFF" />
            <path d="M54 81H66" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
        @elseif ($mood === 'rest')
            <!-- Istirahat santai: mata melengkung rileks -->
            <path d="M40 69C43 73 49 73 52 69" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
            <path d="M68 69C71 73 77 73 80 69" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
            <circle cx="60" cy="80" r="3.2" fill="#0284C7" opacity="0.7" />
        @elseif ($mood === 'celebrate')
            <!-- Selebrasi: mata gembira melengkung ke atas & senyum lebar -->
            <path d="M40 70C43 65 49 65 52 70" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <path d="M68 70C71 65 77 65 80 70" stroke="#0C4A6E" stroke-width="3.2" stroke-linecap="round" />
            <circle cx="37" cy="76" r="4.5" fill="#F472B6" opacity="0.45" />
            <circle cx="83" cy="76" r="4.5" fill="#F472B6" opacity="0.45" />
            <path d="M50 79C54 86 66 86 70 79" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
        @else
            <!-- Calm (default): tenang & ramah -->
            <circle cx="46" cy="68" r="4.5" fill="#0C4A6E" />
            <circle cx="74" cy="68" r="4.5" fill="#0C4A6E" />
            <circle cx="47.5" cy="66.5" r="1.5" fill="#FFFFFF" />
            <circle cx="75.5" cy="66.5" r="1.5" fill="#FFFFFF" />
            <path d="M53 79C56 83.5 64 83.5 67 79" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round" />
        @endif

        <defs>
            <linearGradient id="amoWaveGrad" x1="60" y1="16" x2="60" y2="108" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#38BDF8" />
                <stop offset="65%" stop-color="#0EA5E9" />
                <stop offset="100%" stop-color="#0284C7" />
            </linearGradient>
        </defs>
    </svg>
</div>