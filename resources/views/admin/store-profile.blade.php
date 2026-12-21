{{-- An admin's public store page: shown in "Owner Resmi" on the home page. Included by admin/password.blade.php. --}}
<form id="toko" method="POST" action="{{ route('admin.store-profile.update') }}" enctype="multipart/form-data" class="panel scroll-mt-28 space-y-5 p-6">
    @csrf @method('PUT')
    <div>
        <h2 class="text-lg font-black">Profil toko (Owner Resmi)</h2>
        <p class="muted mt-1">Tampil di beranda dan di <a class="font-bold text-lime-300 hover:underline" href="{{ $me->storeUrl() }}" target="_blank" rel="noopener">halaman tokomu</a>, lengkap dengan produk milikmu. Semua kolom boleh dikosongkan.</p>
        @unless ($me->store_visible)
            <p class="mt-3 rounded-xl border border-amber-300/25 bg-amber-300/5 p-3 text-xs text-amber-200">Tokomu sedang disembunyikan oleh super admin.</p>
        @endunless
    </div>
    <div>
        <label class="label" for="store_banner">Banner</label>
        @if ($me->storeBannerUrl())
            <img src="{{ $me->storeBannerUrl() }}" alt="Banner saat ini" class="mb-3 aspect-[21/8] w-full rounded-xl object-cover">
            <label class="mb-3 flex items-center gap-2 text-sm text-slate-300"><input type="checkbox" name="remove_banner" value="1" class="size-4 accent-lime-300"> Hapus banner ini</label>
        @endif
        <input id="store_banner" name="store_banner" type="file" accept="image/jpeg,image/png,image/webp"
            class="block w-full max-w-sm text-sm text-slate-300 file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-lime-300 file:px-4 file:py-2 file:text-sm file:font-bold file:text-slate-950">
        <p class="muted mt-2 text-xs">Gambar melebar, sekitar 1600 × 610 piksel. Letakkan tulisan di tengah karena pinggirnya bisa terpotong di HP.</p>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div><label class="label" for="store_name">Nama toko</label><input class="field" id="store_name" name="store_name" value="{{ old('store_name', $me->store_name) }}" maxlength="50" placeholder="{{ $me->name }}"></div>
        <div><label class="label" for="store_owner_name">Nama owner</label><input class="field" id="store_owner_name" name="store_owner_name" value="{{ old('store_owner_name', $me->store_owner_name) }}" maxlength="60" placeholder="Nama pemilik toko"></div>
        <div><label class="label" for="store_whatsapp">Nomor WhatsApp</label><input class="field" id="store_whatsapp" name="store_whatsapp" type="tel" inputmode="tel" value="{{ old('store_whatsapp', $me->store_whatsapp) }}" maxlength="20" placeholder="081234567890">
            <p class="muted mt-2 text-xs">Untuk tombol "Hubungi Owner". Kosong = nomor penjual di produk terbarumu.</p></div>
        <div><label class="label" for="store_channel_url">Link saluran WhatsApp</label><input class="field" id="store_channel_url" name="store_channel_url" type="url" value="{{ old('store_channel_url', $me->store_channel_url) }}" maxlength="255" placeholder="https://whatsapp.com/channel/..."></div>
    </div>
    <div><label class="label" for="store_bio">Tentang toko</label><textarea class="field" id="store_bio" name="store_bio" rows="5" maxlength="1000" placeholder="Ceritakan tokomu, garansi, dan akun sosial media.">{{ old('store_bio', $me->store_bio) }}</textarea></div>
    <button class="btn">Simpan profil toko</button>
</form>
