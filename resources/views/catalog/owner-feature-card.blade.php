{{-- One owner on the home page "Layanan" strip: their main game as a badge (and faded behind), round photo with a
     green check, store name, owner name, bio as a quote, product count and "Lihat profil". Fixed colours: same in both themes. --}}
@php($game = $owner->main_game ?? null)
<a href="{{ $owner->storeUrl() }}" class="owner-feature">
    <span class="owner-feature-badge">{{ $game ?? 'ZutoMarket' }}</span>
    <span class="owner-feature-watermark" aria-hidden="true">{{ $game ?? 'Zuto' }}</span>
    <span class="owner-feature-photo">
        @include('layouts.avatar', ['user' => $owner, 'class' => 'size-full rounded-full text-2xl'])
        <span class="owner-feature-check" aria-label="Owner terverifikasi" role="img">
            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 5 5L20 7" /></svg>
        </span>
    </span>
    <span class="owner-feature-name">{{ $owner->storeName() }}</span>
    <span class="owner-feature-role">{{ $owner->store_owner_name ? 'Owner · '.$owner->store_owner_name : 'Owner resmi' }}</span>
    <span class="owner-feature-quote">“{{ $owner->store_bio ? \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $owner->store_bio), 90) : 'Owner terverifikasi di ZutoMarket.' }}”</span>
    <span class="owner-feature-foot">
        <span>{{ $owner->products_count ? $owner->products_count.' produk' : 'Belum ada produk' }}</span>
        <span class="owner-feature-link">Lihat profil
            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
        </span>
    </span>
</a>
