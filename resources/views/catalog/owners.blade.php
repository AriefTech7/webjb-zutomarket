@extends('layouts.app')
@section('title', 'Owner Resmi')
@section('description', 'Daftar owner resmi ZutoMarket. Buka toko mereka untuk melihat akun yang dijual.')
@section('content')
    <section class="shell py-10">
        <p class="eyebrow">Terverifikasi ZutoMarket</p>
        <h1 class="mt-3 text-4xl font-black">Owner Resmi<span class="text-lime-300">.</span></h1>
        <p class="muted mt-4 max-w-2xl">Semua owner yang berjualan di ZutoMarket. Pilih owner untuk membuka tokonya.</p>
        <ul class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 lg:grid-cols-5 xl:grid-cols-6">
            @forelse ($owners as $owner)
                <li>@include('catalog.owner-card', ['owner' => $owner])</li>
            @empty
                <li class="panel col-span-full p-10 text-center">
                    <h2 class="text-xl font-bold">Belum ada owner</h2>
                    <a class="btn mt-5" href="{{ route('catalog') }}">Kembali ke beranda</a>
                </li>
            @endforelse
        </ul>
        <div class="mt-8">{{ $owners->links() }}</div>
    </section>
@endsection
