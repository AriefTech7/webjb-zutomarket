@extends('layouts.app')
@section('content')
    <div class="shell">
        @php($slides = \App\Models\Banner::slides())
        <section class="store-hero group/slider relative my-8 overflow-hidden rounded-3xl border" @if (count($slides) > 1) data-slider aria-roledescription="carousel" aria-label="Banner promo" @endif>
            <h1 class="sr-only">Jual beli akun game di ZutoMarket</h1>
            <div class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-slider-track>
                @foreach ($slides as $slide)
                    <div class="w-full shrink-0 snap-center" @if (count($slides) > 1) role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ count($slides) }}" @endif>
                        @if ($slide['link'])<a href="{{ $slide['link'] }}" class="block">@endif
                        <img class="aspect-[1280/430] h-auto w-full object-cover" src="{{ $slide['url'] }}" width="{{ $slide['width'] }}" height="{{ $slide['height'] }}"
                            alt="{{ $loop->first ? 'Solusi praktis untuk kebutuhan jual beli akun, hanya di zutomarket.id' : 'Banner promo ZutoMarket '.$loop->iteration }}"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        @if ($slide['link'])</a>@endif
                    </div>
                @endforeach
            </div>
            @if (count($slides) > 1)
                <button type="button" class="absolute left-3 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-[#020617]/60 text-white opacity-0 backdrop-blur transition group-hover/slider:opacity-100 focus-visible:opacity-100 md:flex" data-slider-prev aria-label="Banner sebelumnya">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6" /></svg>
                </button>
                <button type="button" class="absolute right-3 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-[#020617]/60 text-white opacity-0 backdrop-blur transition group-hover/slider:opacity-100 focus-visible:opacity-100 md:flex" data-slider-next aria-label="Banner berikutnya">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6" /></svg>
                </button>
                <div class="absolute inset-x-0 bottom-2 flex justify-center gap-1.5 md:bottom-3">
                    @foreach ($slides as $slide)
                        <button type="button" class="h-1.5 w-1.5 rounded-full bg-white/50 transition-all aria-[current=true]:w-5 aria-[current=true]:bg-white md:h-2 md:w-2 md:aria-[current=true]:w-6" data-slider-dot="{{ $loop->index }}" aria-label="Tampilkan banner {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>
                    @endforeach
                </div>
            @endif
        </section>
        @include('catalog.home-shortcuts', ['categories' => $categories->sortByDesc('accounts_count')->values(), 'hasFlashSale' => $flashSale->isNotEmpty()])
        @if ($infos->isNotEmpty())
            <section class="mt-6" aria-labelledby="home-info" data-carousel>
                <div class="panel flex items-center gap-3 px-4 py-3 md:px-5 md:py-4">
                    <svg class="h-5 w-5 shrink-0 text-lime-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10ZM9 12l2 2 4-4" /></svg>
                    <h2 id="home-info" class="text-base font-black md:text-lg">Info Terbaru</h2>
                </div>
                {{-- Phones: the posters run right to left without end (the list is repeated so the loop has no gap). --}}
                @php($infoLoop = array_merge(...array_fill(0, (int) max(1, ceil(4 / $infos->count())), $infos->all())))
                @php($infoIndex = $infos->pluck('id')->flip())
                <div class="info-marquee mt-3 md:hidden" style="--marquee-duration: {{ max(12, count($infoLoop) * 4) }}s">
                    <div class="marquee-track">
                        @foreach ([false, true] as $isCopy)
                            <div class="flex shrink-0 gap-3 pr-3" @if ($isCopy) aria-hidden="true" @endif>
                                @foreach ($infoLoop as $info)
                                    <a class="w-36 shrink-0 overflow-hidden rounded-2xl border border-[#a9c3ff]/15 bg-[#101833]"
                                        href="{{ $info->targetUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $info->title }}" aria-haspopup="dialog" data-info-open="{{ $infoIndex[$info->id] }}"
                                        @if ($isCopy || $loop->index >= $infos->count()) tabindex="-1" @endif>
                                        <img class="aspect-[3/4] w-full object-cover" src="{{ $info->imageUrl() }}" alt="{{ $isCopy ? '' : $info->title }}" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="relative mt-3 hidden md:block">
                    <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pb-1 [scrollbar-width:none]" data-carousel-track>
                        @foreach ($infos as $info)
                            <a class="w-36 shrink-0 snap-start overflow-hidden rounded-2xl border border-[#a9c3ff]/15 bg-[#101833] transition hover:-translate-y-0.5 hover:border-lime-300/40 md:w-52"
                                href="{{ $info->targetUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $info->title }}" aria-haspopup="dialog" data-info-open="{{ $loop->index }}">
                                <img class="aspect-[3/4] w-full object-cover" src="{{ $info->imageUrl() }}" alt="{{ $info->title }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                    <button type="button" class="absolute left-2 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-[#070b1c]/80 text-white backdrop-blur md:flex" data-carousel-prev aria-label="Info sebelumnya">‹</button>
                    <button type="button" class="absolute right-2 top-1/2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-[#070b1c]/80 text-white backdrop-blur md:flex" data-carousel-next aria-label="Info berikutnya">›</button>
                </div>
            </section>
            @include('catalog.info-viewer', ['infos' => $infos])
        @endif
        <div class="mt-8 hidden md:block">
            @include('catalog.search-panel', ['categories' => $categories, 'selected' => '', 'total' => $catalogTotal])
        </div>

        @if ($flashSale->isNotEmpty())
            <section class="mt-6" aria-labelledby="home-flash">
                @include('catalog.section-heading', [
                    'id' => 'home-flash', 'title' => 'Flash Sale ⚡', 'titleClass' => 'text-amber-300', 'linkClass' => 'text-amber-300 hover:text-amber-200',
                    'subtitle' => 'Berakhir dalam <span data-countdown="'.e($flashSale->first()->flash_sale_ends_at->toIso8601ZuluString()).'">'.e($flashSale->first()->flashSaleCountdown()).'</span>',
                    'url' => route('flash-sale'),
                ])
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
                    @foreach ($flashSale as $account)
                        @include('catalog.account-card', ['account' => $account, 'actions' => false])
                    @endforeach
                </div>
            </section>
        @endif

        <section class="{{ $flashSale->isNotEmpty() ? 'mt-7 md:mt-12' : 'mt-6' }}" aria-labelledby="home-available">
            @include('catalog.section-heading', ['id' => 'home-available', 'title' => 'Produk Terbaru', 'url' => route('catalog.all', ['available' => 1]).'#katalog'])
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 xl:grid-cols-4">
                @forelse ($available as $account)
                    {{-- 4 on phones, 6 on 3-column screens, 8 on 4-column screens, so every row is full. --}}
                    <div @class(['contents' => $loop->index < 4, 'hidden md:contents' => $loop->index >= 4 && $loop->index < 6, 'hidden xl:contents' => $loop->index >= 6])>@include('catalog.account-card', ['account' => $account, 'actions' => false])</div>
                @empty
                    <p class="panel col-span-full p-8 text-center text-sm text-slate-400">Belum ada akun yang tersedia.</p>
                @endforelse
            </div>
        </section>

        @if ($rentals->isNotEmpty())
            <section class="mt-7 md:mt-12" aria-labelledby="home-rental">
                @include('catalog.section-heading', ['id' => 'home-rental', 'title' => 'Rental Akun', 'subtitle' => 'Sewa akun dengan paket durasi'])
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
                    @foreach ($rentals as $account)
                        @include('catalog.rental-card', ['account' => $account])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($owners->isNotEmpty())
            @include('catalog.owner-strip', ['owners' => $owners])
        @endif

        @if ($sold->isNotEmpty())
            <section class="mt-7 md:mt-12" aria-labelledby="home-sold">
                @include('catalog.section-heading', ['id' => 'home-sold', 'title' => 'Produk Terjual', 'subtitle' => 'Akun yang baru saja laku'])
                <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-5">
                    @foreach ($sold as $account)
                        @include('catalog.account-card', ['account' => $account, 'actions' => false])
                    @endforeach
                </div>
            </section>
        @endif

        @include('catalog.payment-strip')
    </div>
@endsection
