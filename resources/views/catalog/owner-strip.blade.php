{{-- "Owner Resmi": every admin listed at Owner Web, sideways scrolling; each card opens the owner's store page. --}}
<section class="mt-7 md:mt-12" aria-labelledby="home-owners" data-carousel>
    <div class="mb-4 flex items-end justify-between gap-3">
        <h2 id="home-owners" class="flex items-center gap-2 text-xl font-black tracking-tight md:text-2xl">
            <svg class="size-5 shrink-0 text-lime-300 md:size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 9l1.5-5h15L21 9M4 9v11h16V9M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6" /></svg>
            Layanan
        </h2>
        <a class="shrink-0 text-sm font-bold text-lime-300 hover:text-lime-200" href="{{ route('owners.index', ['tab' => 'owner']) }}">Lihat semua ›</a>
    </div>
    <div class="relative">
        <ul class="flex snap-x gap-3 overflow-x-auto scroll-smooth pb-1 [scrollbar-width:none] md:gap-4" data-carousel-track>
            @foreach ($owners as $owner)
                <li class="flex w-44 shrink-0 snap-start md:w-52">
                    @include('catalog.owner-feature-card', ['owner' => $owner])
                </li>
            @endforeach
        </ul>
        <button type="button" class="absolute left-2 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-[#070b1c]/80 text-white backdrop-blur" data-carousel-prev aria-label="Owner sebelumnya">‹</button>
        <button type="button" class="absolute right-2 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-[#070b1c]/80 text-white backdrop-blur" data-carousel-next aria-label="Owner berikutnya">›</button>
    </div>
</section>
