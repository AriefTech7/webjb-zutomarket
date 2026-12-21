{{-- The public address of an admin's store page with a copy button ([data-copy] in order.js). Expects $owner. --}}
<div class="{{ $class ?? '' }}">
    <label class="label text-xs" for="store-link-{{ $owner->id }}">Link halaman toko{{ $owner->store_visible ? '' : ' (disembunyikan, belum bisa dibuka pembeli)' }}</label>
    <div class="flex gap-2">
        <input id="store-link-{{ $owner->id }}" class="field min-w-0 flex-1" type="text" value="{{ $owner->storeUrl() }}" readonly onfocus="this.select()">
        <button type="button" class="btn-secondary shrink-0" data-copy="{{ $owner->storeUrl() }}">Salin</button>
        @if ($owner->store_visible)
            <a class="btn-secondary shrink-0" href="{{ $owner->storeUrl() }}" target="_blank" rel="noopener">Buka</a>
        @endif
    </div>
</div>
