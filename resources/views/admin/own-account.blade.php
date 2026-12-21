{{-- A super admin's own account (it is not in the list at Owner Web). Included by admin/password.blade.php. --}}
@php($bag = $errors->getBag('admin'.$me->id))
<section class="panel p-6" aria-labelledby="own-account-title">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 id="own-account-title" class="flex flex-wrap items-center gap-2 text-lg font-black">Data akun <span class="rounded-full bg-amber-300/15 px-2 py-0.5 text-[10px] font-black uppercase text-amber-300">Super admin</span></h2>
            <p class="muted mt-1">Dibuat {{ $me->created_at?->format('d/m/Y') }} · {{ $me->ownedAccounts()->count() }} akun game</p>
        </div>
        <form method="POST" action="{{ route('admin.admins.store-visible', $me) }}">
            @csrf @method('PATCH')
            <button class="btn-secondary {{ $me->store_visible ? 'text-emerald-300' : 'text-slate-400' }}" title="Klik untuk {{ $me->store_visible ? 'menyembunyikan' : 'menampilkan' }} tokomu">Halaman toko: {{ $me->store_visible ? 'tampil' : 'disembunyikan' }}</button>
        </form>
    </div>
    @if ($bag->any())
        <ul role="alert" class="mt-4 rounded-xl border border-rose-400/30 bg-rose-400/10 p-3 text-sm text-rose-200">
            @foreach ($bag->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <form method="POST" action="{{ route('admin.admins.update', $me) }}" class="mt-5 grid gap-4 md:grid-cols-2">
        @csrf @method('PUT')
        <div><label class="label" for="own-name">Nama</label><input id="own-name" class="field" name="name" value="{{ old('name', $me->name) }}" maxlength="50" required></div>
        <div><label class="label" for="own-username">Username (untuk login)</label><input id="own-username" class="field" name="username" value="{{ old('username', $me->username) }}" minlength="3" maxlength="50" required autocomplete="username"></div>
        <div><label class="label" for="own-email">Email</label><input id="own-email" class="field" type="email" name="email" value="{{ old('email', $me->email) }}" maxlength="255" required autocomplete="email"></div>
        <div><label class="label" for="own-current">Password kamu (konfirmasi)</label><input id="own-current" class="field" type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="md:col-span-2"><button class="btn">Simpan data akun</button></div>
    </form>
</section>
