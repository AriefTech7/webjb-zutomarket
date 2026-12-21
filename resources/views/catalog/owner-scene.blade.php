{{-- Decoration in the empty right side of a store page's profile: a floating controller with game icons in orbit. Wide screens only. --}}
<div class="owner-scene" aria-hidden="true">
    <div class="owner-scene-stage">
        <svg class="owner-scene-rings" viewBox="0 0 460 230" fill="none" focusable="false">
            <path d="M32 145.8A200 62 -8 1 1 428 90.2A200 62 -8 1 1 32 145.8Z" stroke-width="1.5" stroke-dasharray="3 9" stroke-linecap="round" />
            <ellipse cx="230" cy="118" rx="136" ry="40" transform="rotate(-8 230 118)" stroke-width="1" opacity=".55" />
        </svg>
        @foreach ([[70, 40, 0], [118, 196, 1.4], [176, 28, 2.6], [300, 30, .7], [352, 190, 3.1], [398, 42, 1.9], [262, 208, 2.2], [24, 96, 3.6]] as [$x, $y, $delay])
            <i class="owner-scene-star" style="left:{{ $x }}px;top:{{ $y }}px;animation-delay:-{{ $delay }}s"></i>
        @endforeach
        <span class="owner-scene-glow"></span>
        <svg class="owner-scene-pad" viewBox="0 4 24 17" focusable="false">
            <defs><linearGradient id="owner-pad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5cd6ff" /><stop offset=".55" stop-color="#2f7bff" /><stop offset="1" stop-color="#7a4dff" /></linearGradient></defs>
            <path fill="url(#owner-pad)" d="M7.5 7h9a4 4 0 0 1 3.9 3.1l1.1 6.1a2.5 2.5 0 0 1-4.2 2.2L14.5 16h-5l-2.8 2.4a2.5 2.5 0 0 1-4.2-2.2l1.1-6.1A4 4 0 0 1 7.5 7Z" />
            <path d="M7.8 9.6v3.6M6 11.4h3.6" fill="none" stroke="#fff" stroke-width="1.15" stroke-linecap="round" />
            <g fill="#fff"><circle cx="16.2" cy="9.8" r=".7" /><circle cx="17.8" cy="11.4" r=".7" /><circle cx="14.6" cy="11.4" r=".7" /><circle cx="16.2" cy="13" r=".7" /></g>
        </svg>
        @foreach ([
            ['#38d6ff', 'M6 4h12l3.5 5L12 20.5 2.5 9 6 4ZM2.5 9h19M9 9l3 11.5L15 9l-3-5-3 5'],
            ['#ffc94a', 'M3.5 18.5h17M4 15.5 3 6.5l5 3.8L12 4l4 6.3 5-3.8-1 9H4Z'],
            ['#ff6fae', 'M13 2.5 5 13.5h6l-1 8 8-11h-6l1-8Z'],
            ['#a98bff', 'M7.5 3.5h9v6a4.5 4.5 0 0 1-9 0v-6ZM7.5 5.5H4a3.5 3.5 0 0 0 3.7 4M16.5 5.5H20a3.5 3.5 0 0 1-3.7 4M12 14v4M8 20.5h8'],
            ['#4be0a4', 'M12 21.5s7.5-3.8 7.5-9.5V5.5L12 2.8 4.5 5.5V12c0 5.7 7.5 9.5 7.5 9.5ZM9 12l2.2 2.2L15.2 10'],
        ] as [$tint, $path])
            <span class="owner-scene-item" style="--tint:{{ $tint }};animation-delay:{{ -4 * $loop->index }}s"><svg viewBox="0 0 24 24" focusable="false"><path d="{{ $path }}" /></svg></span>
        @endforeach
    </div>
</div>
