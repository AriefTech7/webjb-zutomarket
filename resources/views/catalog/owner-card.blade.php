{{-- One "Owner Resmi" card: photo, store name with the blue check, product count; opens the owner's store page. --}}
<a href="{{ $owner->storeUrl() }}" class="panel flex h-full flex-col items-center px-3 py-4 text-center transition hover:border-lime-300/50">
    @include('layouts.avatar', ['user' => $owner, 'class' => 'size-14 shrink-0 rounded-full text-xl ring-2 ring-lime-300/25 md:size-16'])
    <span class="mt-3 line-clamp-2 w-full break-words text-sm font-black leading-5">{{ $owner->storeName() }}@include('layouts.verified-badge', ['class' => 'size-4'])</span>
    <span class="mt-auto pt-1.5 text-xs font-semibold text-slate-400">{{ $owner->products_count ? $owner->products_count.' produk' : 'Belum ada produk' }}</span>
</a>
