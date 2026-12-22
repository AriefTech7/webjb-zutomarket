{{-- "Owner Resmi": every admin listed at Owner Web, sideways scrolling; each card opens the owner's store page. --}}
<section class="mt-7 md:mt-12" aria-labelledby="home-owners" data-carousel>
    <h2 id="home-owners" class="mb-4 flex items-center gap-2 text-xl font-black tracking-tight md:text-2xl">
        <svg class="size-5 shrink-0 text-lime-300 md:size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 9l1.5-5h15L21 9M4 9v11h16V9M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6" /></svg>
        Owner Resmi
    </h2>
    <div class="relative">
        <ul class="flex snap-x gap-3 overflow-x-auto scroll-smooth pb-1 [scrollbar-width:none] md:gap-4" data-carousel-track>
            @foreach ($owners as $owner)
                <li class="w-32 shrink-0 snap-start md:w-44">
                    <a href="{{ $owner->storeUrl() }}" class="panel flex h-full flex-col items-center px-3 py-4 text-center transition hover:border-lime-300/50">
                        @include('layouts.avatar', ['user' => $owner, 'class' => 'size-14 shrink-0 rounded-full text-xl ring-2 ring-lime-300/25 md:size-16'])
                        <span class="mt-3 line-clamp-2 w-full break-words text-sm font-black leading-5">{{ $owner->storeName() }}@include('layouts.verified-badge', ['class' => 'size-4'])</span>
                        <span class="mt-auto pt-1.5 text-xs font-semibold text-slate-400">{{ $owner->products_count ? $owner->products_count.' produk' : 'Belum ada produk' }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <button type="button" class="absolute left-2 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-[#070b1c]/80 text-white backdrop-blur" data-carousel-prev aria-label="Owner sebelumnya">‹</button>
        <button type="button" class="absolute right-2 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-[#070b1c]/80 text-white backdrop-blur" data-carousel-next aria-label="Owner berikutnya">›</button>
    </div>
</section>
