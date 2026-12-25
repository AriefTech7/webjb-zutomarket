@extends('layouts.app')
@section('title', 'Layanan')
@section('description', 'Partner resmi ZutoMarket. Hubungi partner lewat WhatsApp atau buka tokonya untuk melihat akun yang dijual.')
@section('content')
    <section class="shell py-8 md:py-10">
        <h1 class="sr-only">Layanan</h1>
        {{-- Tabs: only "Partner Resmi" for now; more services can be added next to it. --}}
        <nav class="flex flex-wrap gap-2" aria-label="Layanan">
            <span class="partner-tab" aria-current="page">Partner Resmi ZutoMarket</span>
        </nav>
        @if ($owners->total())
            <div class="panel mt-5 flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <p class="text-xs font-semibold text-slate-300 md:text-sm">Menampilkan {{ $owners->firstItem() }}–{{ $owners->lastItem() }} dari {{ $owners->total() }} partner</p>
                @if ($owners->hasPages())
                    <nav class="flex items-center gap-1.5" aria-label="Halaman">
                        @foreach ($owners->getUrlRange(1, $owners->lastPage()) as $page => $url)
                            <a href="{{ $url }}" class="partner-page {{ $page === $owners->currentPage() ? 'is-active' : '' }}" @if ($page === $owners->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        @endif
        <ul class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4">
            @forelse ($owners as $owner)
                <li class="flex">@include('catalog.partner-card', ['owner' => $owner])</li>
            @empty
                <li class="panel col-span-full p-10 text-center">
                    <h2 class="text-xl font-bold">Belum ada partner</h2>
                    <a class="btn mt-5" href="{{ route('catalog') }}">Kembali ke beranda</a>
                </li>
            @endforelse
        </ul>
        <div class="mt-8">{{ $owners->links() }}</div>
    </section>
@endsection
