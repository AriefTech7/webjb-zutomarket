@extends('layouts.app')
@section('title', $tab === 'owner' ? 'Owner · Layanan' : 'Layanan')
@section('description', 'Partner resmi dan owner ZutoMarket. Hubungi partner lewat WhatsApp atau buka toko owner untuk melihat akun yang dijual.')
@section('content')
    @php($items = $tab === 'owner' ? $owners : $partners)
    @php($noun = $tab === 'owner' ? 'owner' : 'partner')
    <section class="shell py-8 md:py-10">
        <h1 class="sr-only">Layanan</h1>
        <nav class="flex flex-wrap gap-2" aria-label="Layanan">
            <a href="{{ route('owners.index') }}" class="partner-tab {{ $tab === 'partner' ? 'is-active' : '' }}" @if ($tab === 'partner') aria-current="page" @endif>Partner Resmi ZutoMarket</a>
            <a href="{{ route('owners.index', ['tab' => 'owner']) }}" class="partner-tab {{ $tab === 'owner' ? 'is-active' : '' }}" @if ($tab === 'owner') aria-current="page" @endif>Owner</a>
        </nav>
        @if ($items->total())
            <div class="panel mt-5 flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <p class="text-xs font-semibold text-slate-300 md:text-sm">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} {{ $noun }}</p>
                @if ($items->hasPages())
                    <nav class="flex items-center gap-1.5" aria-label="Halaman">
                        @foreach ($items->getUrlRange(1, $items->lastPage()) as $page => $url)
                            <a href="{{ $url }}" class="partner-page {{ $page === $items->currentPage() ? 'is-active' : '' }}" @if ($page === $items->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        @endif
        @if ($tab === 'owner')
            <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 lg:grid-cols-4">
                @forelse ($owners as $owner)
                    <li class="flex">@include('catalog.owner-feature-card', ['owner' => $owner])</li>
                @empty
                    <li class="panel col-span-full p-10 text-center">
                        <h2 class="text-xl font-bold">Belum ada owner</h2>
                        <a class="btn mt-5" href="{{ route('catalog') }}">Kembali ke beranda</a>
                    </li>
                @endforelse
            </ul>
        @else
            <ul class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4">
                @forelse ($partners as $partner)
                    <li class="flex">@include('catalog.partner-card', ['partner' => $partner])</li>
                @empty
                    <li class="panel col-span-full p-10 text-center">
                        <h2 class="text-xl font-bold">Belum ada partner</h2>
                        <a class="btn mt-5" href="{{ route('owners.index', ['tab' => 'owner']) }}">Lihat owner</a>
                    </li>
                @endforelse
            </ul>
        @endif
        <div class="mt-8">{{ $items->links() }}</div>
    </section>
@endsection
