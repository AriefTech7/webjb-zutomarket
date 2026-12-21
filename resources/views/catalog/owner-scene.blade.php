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
        {{-- Own drawing (no stock art), with the store's logo as a sticker on the left grip. --}}
        <svg class="owner-scene-pad" viewBox="0 0 320 226" focusable="false">
            <defs>
                <linearGradient id="pad-body" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b9e2ff" /><stop offset=".6" stop-color="#8cc4f5" /><stop offset="1" stop-color="#5f93dd" /></linearGradient>
                <clipPath id="pad-clip"><path id="pad-shape" d="M84 40C106 30 122 50 160 50S214 30 236 40C274 56 302 122 306 172C309 209 280 222 256 202C234 184 222 158 194 156H126C98 158 86 184 64 202C40 222 11 209 14 172C18 122 46 56 84 40Z" /></clipPath>
            </defs>
            <g fill="none" stroke="#d9efff" stroke-width="11" stroke-linejoin="round"><path d="M62 50C66 26 84 16 114 24L118 46Z" /><path d="M258 50C254 26 236 16 206 24L202 46Z" /><use href="#pad-shape" /></g>
            <g fill="#3f55b5" stroke="#0f1640" stroke-width="5" stroke-linejoin="round"><path d="M62 50C66 26 84 16 114 24L118 46Z" /><path d="M258 50C254 26 236 16 206 24L202 46Z" /></g>
            <use href="#pad-shape" fill="url(#pad-body)" />
            <g clip-path="url(#pad-clip)">
                <path d="M14 172C18 122 46 56 84 40C106 30 122 50 160 50S214 30 236 40C274 56 302 122 306 172" fill="none" stroke="#e4f4ff" stroke-width="17" opacity=".75" />
                <path d="M8 180C24 214 50 206 68 188C88 168 98 148 126 146H194C222 148 232 168 252 188C270 206 296 214 312 180V230H8Z" fill="#456bb8" opacity=".75" />
            </g>
            <use href="#pad-shape" fill="none" stroke="#0f1640" stroke-width="6" stroke-linejoin="round" />
            <g stroke="#0f1640" stroke-width="4.5"><circle cx="90" cy="90" r="33" fill="#eaf2ff" /><circle cx="230" cy="90" r="33" fill="#eaf2ff" /></g>
            <path d="M66 104 104 66M76 112 112 76M206 104 244 66M216 112 252 76" stroke="#bfd0f2" stroke-width="7" stroke-linecap="round" />
            <path d="M83 68h14v15h15v14H97v15H83V97H68V83h15Z" fill="#1b2357" stroke="#0f1640" stroke-width="3" stroke-linejoin="round" />
            <g stroke="#0f1640" stroke-width="3.5"><circle class="owner-scene-key" cx="230" cy="72" r="9" fill="#8f7cf0" /><circle class="owner-scene-key" cx="248" cy="90" r="9" fill="#ff7db8" /><circle class="owner-scene-key" cx="230" cy="108" r="9" fill="#46d3a0" /><circle class="owner-scene-key" cx="212" cy="90" r="9" fill="#3d8bff" /></g>
            <g fill="#1b2357"><rect x="135" y="76" width="20" height="10" rx="4" /><rect x="165" y="76" width="20" height="10" rx="4" /></g>
            <circle cx="160" cy="105" r="8" fill="#38d6ff" stroke="#0f1640" stroke-width="4" class="owner-scene-led" />
            <g stroke="#0f1640" stroke-width="4.5"><circle cx="126" cy="138" r="25" fill="#5b82cf" /><circle cx="194" cy="138" r="25" fill="#5b82cf" /><circle cx="126" cy="138" r="16" fill="#1b2357" /><circle cx="194" cy="138" r="16" fill="#1b2357" /></g>
            <g fill="#8f9bf0"><circle cx="131" cy="132" r="6" /><circle cx="199" cy="132" r="6" /></g>
            <path d="M279 132 251 163l14 3-9 25 31-33-14-4Z" fill="#8f7cf0" stroke="#fff" stroke-width="3" stroke-linejoin="round" />
            <image class="owner-scene-sticker" href="{{ asset('images/zuto-logo.webp') }}" x="16" y="126" width="82" height="64" />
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
