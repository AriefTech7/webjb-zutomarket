@extends('layouts.admin')
@section('title', 'Partner Resmi')
@section('admin-title', 'Partner Resmi')
@section('admin-content')
    <p class="muted mb-5">Partner tampil sebagai kartu di halaman <a class="font-bold text-lime-300 hover:underline" href="{{ route('owners.index') }}" target="_blank">Layanan</a>, tab "Partner Resmi". Partner berbeda dari Owner Web: tidak punya akun login, pembeli menghubunginya lewat WhatsApp. Poster sebaiknya tegak dengan rasio <strong>4:5</strong> (misalnya 800 × 1000 px), JPG/PNG/WebP maksimal 10 MB. Tanpa poster, kartu memakai poster otomatis dari nama partner. Urutan kecil tampil lebih dulu.</p>

    <form method="POST" action="{{ route('admin.partners.store') }}" enctype="multipart/form-data" class="panel mb-8 grid gap-4 p-5 md:grid-cols-2 md:p-6">
        @csrf
        <h2 class="text-lg font-bold md:col-span-2">Tambah partner</h2>
        <div><label class="label" for="new-partner-name">Nama partner</label>
            <input class="field" id="new-partner-name" name="name" value="{{ old('name') }}" maxlength="60" required placeholder="Contoh: Dill JB"></div>
        <div><label class="label" for="new-partner-whatsapp">Nomor WhatsApp</label>
            <input class="field" id="new-partner-whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" maxlength="20" inputmode="tel" required placeholder="081234567890"></div>
        <div><label class="label" for="new-partner-note">Keterangan singkat (opsional)</label>
            <input class="field" id="new-partner-note" name="note" value="{{ old('note') }}" maxlength="80" placeholder="Contoh: Jual beli akun Mobile Legends"></div>
        <div><label class="label" for="new-partner-order">Urutan</label>
            <input class="field" id="new-partner-order" name="sort_order" type="number" min="0" max="999" value="{{ old('sort_order', $partners->max('sort_order') + 1) }}"></div>
        <div class="md:col-span-2"><label class="label" for="new-partner-poster">Poster (opsional)</label>
            <input class="field" id="new-partner-poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp"></div>
        <label class="flex items-center gap-2 text-sm font-semibold md:col-span-2"><input type="checkbox" name="is_visible" value="1" checked> Tampilkan di halaman Layanan</label>
        <div class="md:col-span-2"><button class="btn">Tambah partner</button></div>
    </form>

    <h2 class="mb-3 text-lg font-bold">Daftar partner ({{ $partners->count() }})</h2>
    @if ($partners->isEmpty())
        <div class="panel p-5"><p class="muted text-sm">Belum ada partner. Tab "Partner Resmi" di halaman Layanan menampilkan "Belum ada partner".</p></div>
    @endif
    <div class="grid gap-4">
        @foreach ($partners as $partner)
            <div class="panel grid gap-4 p-4 sm:grid-cols-[11rem_1fr] md:p-5">
                <div class="w-44 {{ $partner->is_visible ? '' : 'opacity-50' }}">@include('catalog.partner-card', ['partner' => $partner])</div>
                <div>
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-sm font-bold">{{ $partner->name }} <span class="muted font-normal">· urutan {{ $partner->sort_order }} · {{ $partner->is_visible ? 'tampil' : 'disembunyikan' }}</span></p>
                        <form method="POST" action="{{ route('admin.partners.destroy', $partner) }}" data-confirm="Hapus partner {{ $partner->name }}?">
                            @csrf @method('DELETE')
                            <button class="btn-secondary text-rose-300">Hapus</button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('admin.partners.update', $partner) }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-2">
                        @csrf @method('PUT')
                        <div><label class="label text-xs" for="partner-name-{{ $partner->id }}">Nama partner</label>
                            <input class="field" id="partner-name-{{ $partner->id }}" name="name" value="{{ $partner->name }}" maxlength="60" required></div>
                        <div><label class="label text-xs" for="partner-whatsapp-{{ $partner->id }}">Nomor WhatsApp</label>
                            <input class="field" id="partner-whatsapp-{{ $partner->id }}" name="whatsapp" value="{{ $partner->whatsapp }}" maxlength="20" inputmode="tel" required></div>
                        <div><label class="label text-xs" for="partner-note-{{ $partner->id }}">Keterangan singkat</label>
                            <input class="field" id="partner-note-{{ $partner->id }}" name="note" value="{{ $partner->note }}" maxlength="80"></div>
                        <div><label class="label text-xs" for="partner-order-{{ $partner->id }}">Urutan</label>
                            <input class="field" id="partner-order-{{ $partner->id }}" name="sort_order" type="number" min="0" max="999" value="{{ $partner->sort_order }}"></div>
                        <div class="md:col-span-2"><label class="label text-xs" for="partner-poster-{{ $partner->id }}">{{ $partner->poster_path ? 'Ganti poster (opsional)' : 'Poster (opsional)' }}</label>
                            <input class="field" id="partner-poster-{{ $partner->id }}" name="poster" type="file" accept="image/jpeg,image/png,image/webp"></div>
                        <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold md:col-span-2">
                            <label class="flex items-center gap-2"><input type="checkbox" name="is_visible" value="1" @checked($partner->is_visible)> Tampilkan</label>
                            @if ($partner->poster_path)
                                <label class="flex items-center gap-2"><input type="checkbox" name="remove_poster" value="1"> Hapus poster</label>
                            @endif
                        </div>
                        <div class="md:col-span-2"><button class="btn">Simpan</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection
