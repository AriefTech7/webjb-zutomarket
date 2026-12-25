{{-- One "Partner Resmi" card on Layanan (/owner): the poster from Admin > Partner Resmi (or one made from the name
     and the ZutoMarket logo when there is none), then the name, a short note and a WhatsApp button. --}}
<article class="partner-card panel">
    <a href="{{ $partner->whatsappUrl() }}" class="partner-poster {{ $partner->posterUrl() ? 'has-image' : '' }}" target="_blank" rel="noopener noreferrer" aria-label="Chat {{ $partner->name }} via WhatsApp">
        @if ($poster = $partner->posterUrl())
            <img src="{{ $poster }}" alt="Poster {{ $partner->name }}" class="size-full object-cover" loading="lazy">
        @else
            <span class="partner-poster-title">Partner<small>Resmi</small></span>
            <span class="partner-poster-pair">
                <span class="partner-poster-item">
                    <span class="partner-poster-frame is-initial text-3xl font-black text-[#ffffff] md:text-4xl" style="background: hsl({{ ($partner->id * 67) % 360 }} 70% 50%)">{{ $partner->initial() }}</span>
                    <span class="partner-poster-pill">{{ $partner->name }}</span>
                </span>
                <span class="partner-poster-item">
                    <span class="partner-poster-frame"><img src="{{ asset('images/icons/icon-192.png') }}" alt="" class="size-full object-cover" loading="lazy"></span>
                    <span class="partner-poster-pill">ZutoMarket</span>
                </span>
            </span>
            <span class="partner-poster-seal">
                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 5 5L20 7" /></svg>Terverifikasi
            </span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-3 md:p-4">
        <p class="partner-label">Partner Resmi ZutoMarket</p>
        <h2 class="mt-1 line-clamp-2 break-words text-sm font-black uppercase leading-5 md:text-base">{{ $partner->name }}</h2>
        @if ($partner->note)
            <p class="mt-1 line-clamp-2 text-xs font-semibold text-slate-400">{{ $partner->note }}</p>
        @endif
        <div class="mt-auto border-t border-white/10 pt-3">
            <p class="partner-contact">Hubungi</p>
            <a class="partner-btn" href="{{ $partner->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3H13a8.5 8.5 0 0 1 8 8v.5Z" /></svg>Chat via WhatsApp</a>
        </div>
    </div>
</article>
