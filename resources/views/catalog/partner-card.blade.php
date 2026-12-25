{{-- One "Partner Resmi" card on Layanan (/owner): a poster built from the owner's photo and the ZutoMarket logo,
     then the store name and a WhatsApp button (store page when the owner has no WA number). --}}
@php($whatsapp = $owner->storeWhatsappUrl())
<article class="partner-card panel">
    <a href="{{ $owner->storeUrl() }}" class="partner-poster" aria-label="Buka toko {{ $owner->storeName() }}">
        <span class="partner-poster-title">Partner<small>Resmi</small></span>
        <span class="partner-poster-pair">
            <span class="partner-poster-item">
                <span class="partner-poster-frame">@include('layouts.avatar', ['user' => $owner, 'class' => 'size-full text-3xl md:text-4xl'])</span>
                <span class="partner-poster-pill">{{ $owner->storeName() }}</span>
            </span>
            <span class="partner-poster-item">
                <span class="partner-poster-frame"><img src="{{ asset('images/icons/icon-192.png') }}" alt="" class="size-full object-cover" loading="lazy"></span>
                <span class="partner-poster-pill">ZutoMarket</span>
            </span>
        </span>
        <span class="partner-poster-seal">
            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 5 5L20 7" /></svg>Terverifikasi
        </span>
    </a>
    <div class="flex flex-1 flex-col p-3 md:p-4">
        <p class="partner-label">Partner Resmi ZutoMarket</p>
        <h2 class="mt-1 line-clamp-2 break-words text-sm font-black uppercase leading-5 md:text-base">
            <a href="{{ $owner->storeUrl() }}" class="hover:underline">{{ $owner->storeName() }}</a>@include('layouts.verified-badge', ['class' => 'size-4'])
        </h2>
        <p class="mt-1 text-xs font-semibold text-slate-400">{{ $owner->products_count ? $owner->products_count.' produk' : 'Belum ada produk' }}</p>
        <div class="mt-auto border-t border-white/10 pt-3">
            <p class="partner-contact">Hubungi</p>
            @if ($whatsapp)
                <a class="partner-btn" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3H13a8.5 8.5 0 0 1 8 8v.5Z" /></svg>Chat via WhatsApp</a>
            @else
                <a class="partner-btn" href="{{ $owner->storeUrl() }}">Lihat toko</a>
            @endif
        </div>
    </div>
</article>
