@extends('layouts.admin')
@section('title', 'Owner Web')
@section('admin-title', 'Owner Web')
@section('admin-content')
    {{-- A refused form opens again. Refused edits of an existing admin keep their errors in a bag of their own. --}}
    @php($creating = $errors->hasAny(['name', 'username', 'email', 'password']) || ($errors->has('current_password') && old('username')))
    <div class="mb-8" data-expand-group>
        <button type="button" class="btn" data-expand="create-admin" aria-controls="create-admin" aria-expanded="{{ $creating ? 'true' : 'false' }}">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" /></svg>Buat akun admin
        </button>
        <form id="create-admin" method="POST" action="{{ route('admin.admins.store') }}" class="panel mt-4 p-5 md:p-6" @unless ($creating) hidden @endunless>
            @csrf
            <h2 class="mb-4 text-lg font-bold">Akun admin baru</h2>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div><label class="label text-xs" for="admin-name">Nama</label><input id="admin-name" class="field min-h-12" name="name" value="{{ $creating ? old('name') : '' }}" maxlength="50" required autocomplete="off" placeholder="Contoh: Admin Rental"></div>
                <div><label class="label text-xs" for="admin-username">Username (untuk login)</label><input id="admin-username" class="field min-h-12" name="username" value="{{ $creating ? old('username') : '' }}" minlength="3" maxlength="50" required autocomplete="off" placeholder="Huruf, angka, - atau _"></div>
                <div class="md:col-span-2 xl:col-span-1"><label class="label text-xs" for="admin-email">Email</label><input id="admin-email" class="field min-h-12" type="email" name="email" value="{{ $creating ? old('email') : '' }}" maxlength="255" required autocomplete="off" placeholder="admin2@contoh.com"></div>
                <div><label class="label text-xs" for="admin-password">Password admin baru</label>@include('auth.partials.password-field', ['id' => 'admin-password', 'name' => 'password', 'autocomplete' => 'new-password', 'minlength' => 8, 'placeholder' => 'Minimal 8 karakter'])</div>
                <div><label class="label text-xs" for="admin-password-confirmation">Ulangi password</label>@include('auth.partials.password-field', ['id' => 'admin-password-confirmation', 'name' => 'password_confirmation', 'autocomplete' => 'new-password', 'minlength' => 8, 'placeholder' => 'Ketik sekali lagi'])</div>
                <div class="md:col-span-2 xl:col-span-1"><label class="label text-xs" for="admin-current-password">Password kamu (konfirmasi)</label>@include('auth.partials.password-field', ['id' => 'admin-current-password', 'name' => 'current_password', 'autocomplete' => 'current-password', 'placeholder' => 'Password akunmu sendiri'])</div>
            </div>
            <div class="mt-5 flex flex-wrap gap-2"><button class="btn">Buat akun</button><button type="button" class="btn-secondary" data-expand-close>Batal</button></div>
        </form>
    </div>

    <h2 class="text-lg font-bold">Daftar admin ({{ $admins->count() }})</h2>
    <p class="muted mb-3 mt-1">Akunmu sendiri ada di <a class="font-bold text-lime-300 hover:underline" href="{{ route('admin.password') }}">Profil &amp; password</a>.</p>
    <div class="space-y-3">
        @forelse ($admins as $admin)
            @php($bag = $errors->getBag('admin'.$admin->id))
            {{-- After a refused save the same form opens again. --}}
            @php($openForm = match (true) {
                $bag->hasAny(['name', 'username', 'email']), $bag->has('current_password') && old('username') => 'edit',
                $bag->any() => 'password',
                default => null,
            })
            <article class="panel p-4 md:p-5" data-expand-group>
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4">
                    <div class="flex min-w-0 flex-1 basis-72 items-center gap-3">
                        @include('layouts.avatar', ['user' => $admin, 'class' => 'size-11 shrink-0 rounded-full text-base', 'alt' => 'Foto '.$admin->username])
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-1.5 font-bold text-white">{{ $admin->username }}
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-black uppercase {{ $admin->is_super_admin ? 'bg-amber-300/15 text-amber-300' : 'bg-white/10 text-slate-300' }}">{{ $admin->is_super_admin ? 'Super admin' : 'Admin' }}</span></p>
                            <p class="break-words text-xs leading-5 text-slate-400">{{ $admin->name }} · {{ $admin->email }} · dibuat {{ $admin->created_at?->format('d/m/Y') }} · {{ $admin->owned_accounts_count }} akun game</p>
                        </div>
                    </div>
                    <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap">
                        <form method="POST" action="{{ route('admin.admins.store-visible', $admin) }}">
                            @csrf @method('PATCH')
                            <button class="btn-secondary w-full {{ $admin->store_visible ? 'text-emerald-300' : 'text-slate-400' }}" title="Klik untuk {{ $admin->store_visible ? 'menyembunyikan' : 'menampilkan' }} toko ini">{{ $admin->is_super_admin ? 'Halaman toko' : 'Owner Resmi' }}: {{ $admin->store_visible ? 'tampil' : 'disembunyikan' }}</button>
                        </form>
                        <button type="button" class="btn-secondary aria-expanded:border-lime-300 aria-expanded:text-lime-300" data-expand="admin-{{ $admin->id }}-edit" aria-controls="admin-{{ $admin->id }}-edit" aria-expanded="{{ $openForm === 'edit' ? 'true' : 'false' }}">Edit</button>
                        <button type="button" class="btn-secondary aria-expanded:border-lime-300 aria-expanded:text-lime-300" data-expand="admin-{{ $admin->id }}-password" aria-controls="admin-{{ $admin->id }}-password" aria-expanded="{{ $openForm === 'password' ? 'true' : 'false' }}">Ganti password</button>
                        <button type="button" class="btn-secondary text-rose-300 aria-expanded:border-rose-300" data-expand="admin-{{ $admin->id }}-delete" aria-controls="admin-{{ $admin->id }}-delete" aria-expanded="false">Hapus</button>
                    </div>
                </div>

                @if ($bag->any())
                    <ul role="alert" class="mt-4 rounded-xl border border-rose-400/30 bg-rose-400/10 p-3 text-sm text-rose-200">
                        @foreach ($bag->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif

                <form id="admin-{{ $admin->id }}-edit" method="POST" action="{{ route('admin.admins.update', $admin) }}" class="mt-4 border-t border-white/10 pt-4" @if ($openForm !== 'edit') hidden @endif>
                    @csrf @method('PUT')
                    <h3 class="mb-3 font-bold">Edit data {{ $admin->username }}</h3>
                    <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-4">
                        <div><label class="label text-xs" for="edit-name-{{ $admin->id }}">Nama</label><input id="edit-name-{{ $admin->id }}" class="field" name="name" value="{{ $openForm === 'edit' ? old('name') : $admin->name }}" maxlength="50" required></div>
                        <div><label class="label text-xs" for="edit-username-{{ $admin->id }}">Username (untuk login)</label><input id="edit-username-{{ $admin->id }}" class="field" name="username" value="{{ $openForm === 'edit' ? old('username') : $admin->username }}" minlength="3" maxlength="50" required autocomplete="off"></div>
                        <div><label class="label text-xs" for="edit-email-{{ $admin->id }}">Email</label><input id="edit-email-{{ $admin->id }}" class="field" type="email" name="email" value="{{ $openForm === 'edit' ? old('email') : $admin->email }}" maxlength="255" required autocomplete="off"></div>
                        <div><label class="label text-xs" for="edit-current-{{ $admin->id }}">Password kamu (konfirmasi)</label><input id="edit-current-{{ $admin->id }}" class="field" type="password" name="current_password" required autocomplete="current-password"></div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                        <div class="flex flex-wrap gap-2"><button class="btn">Simpan</button><button type="button" class="btn-secondary" data-expand-close>Batal</button></div>
                        @include('admin.store-link', ['owner' => $admin, 'class' => 'w-full lg:max-w-xl'])
                    </div>
                </form>

                <form id="admin-{{ $admin->id }}-password" method="POST" action="{{ route('admin.admins.password', $admin) }}" class="mt-4 border-t border-white/10 pt-4" @if ($openForm !== 'password') hidden @endif>
                    @csrf @method('PUT')
                    <h3 class="font-bold">Ganti password {{ $admin->username }}</h3>
                    <p class="muted mb-3 mt-1 text-xs">{{ $admin->username }} akan keluar dari perangkat lain dan harus login dengan password baru.</p>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div><label class="label text-xs" for="new-pass-{{ $admin->id }}">Password baru</label><input id="new-pass-{{ $admin->id }}" class="field" type="password" name="new_password" minlength="8" required autocomplete="new-password"></div>
                        <div><label class="label text-xs" for="new-pass2-{{ $admin->id }}">Ulangi password baru</label><input id="new-pass2-{{ $admin->id }}" class="field" type="password" name="new_password_confirmation" minlength="8" required autocomplete="new-password"></div>
                        <div><label class="label text-xs" for="pass-current-{{ $admin->id }}">Password kamu (konfirmasi)</label><input id="pass-current-{{ $admin->id }}" class="field" type="password" name="current_password" required autocomplete="current-password"></div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2"><button class="btn">Simpan password</button><button type="button" class="btn-secondary" data-expand-close>Batal</button></div>
                </form>

                <form id="admin-{{ $admin->id }}-delete" method="POST" action="{{ route('admin.admins.destroy', $admin) }}" class="mt-4 border-t border-white/10 pt-4" hidden>
                    @csrf @method('DELETE')
                    <h3 class="font-bold text-rose-300">Hapus {{ $admin->username }}?</h3>
                    <p class="muted mb-3 mt-1 text-xs">Akun game milik {{ $admin->username }} dipindahkan ke kamu dan tetap ada di toko.</p>
                    <div class="max-w-sm"><label class="label text-xs" for="delete-current-{{ $admin->id }}">Password kamu (konfirmasi)</label><input id="delete-current-{{ $admin->id }}" class="field" type="password" name="current_password" required autocomplete="current-password"></div>
                    <div class="mt-4 flex flex-wrap gap-2"><button class="btn-secondary border-rose-300/40 text-rose-300">Ya, hapus {{ $admin->username }}</button><button type="button" class="btn-secondary" data-expand-close>Batal</button></div>
                </form>
            </article>
        @empty
            <p class="panel p-10 text-center text-sm text-slate-400">Belum ada admin lain.</p>
        @endforelse
    </div>
@endsection
