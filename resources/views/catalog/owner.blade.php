@extends('layouts.app')
@section('title', $owner->storeName())
@section('description', \Illuminate\Support\Str::limit($owner->store_bio ?: 'Akun game dari '.$owner->storeName().', owner resmi di ZutoMarket.', 150))
@section('content')
    <div class="shell py-6 md:py-8">
        <a class="inline-flex items-center gap-2 text-sm font-bold text-slate-300 hover:text-white" href="{{ route('owners.index', ['tab' => 'owner']) }}"><span aria-hidden="true">←</span> Kembali ke Layanan</a>

        <section class="panel mt-4 overflow-hidden" aria-labelledby="owner-name">
            @if ($owner->storeBannerUrl())
                <img src="{{ $owner->storeBannerUrl() }}" alt="" width="1280" height="487" class="aspect-[1280/487] w-full object-cover">
            @else
                <div class="owner-cover h-28 md:h-44" aria-hidden="true"></div>
            @endif
            <div class="owner-profile border-t-2 border-white px-5 pb-6 md:px-7 md:pb-7">
                @include('catalog.owner-scene')
                <div class="flex items-end gap-4">
                    @include('layouts.avatar', ['user' => $owner, 'class' => 'relative -mt-10 size-20 shrink-0 rounded-2xl text-3xl ring-4 ring-[#101833] md:-mt-14 md:size-28 md:rounded-3xl md:text-4xl', 'alt' => 'Foto '.$owner->storeName()])
                    <div class="min-w-0 pt-3">
                        <h1 id="owner-name" class="break-words text-2xl font-black leading-tight md:text-4xl">{{ $owner->storeName() }}@include('layouts.verified-badge', ['class' => 'size-6 md:size-8'])</h1>
                        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-300 md:text-sm">
                            <span class="inline-flex items-center gap-1.5 font-bold text-lime-300">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10ZM9 12l2 2 4-4" /></svg>Owner resmi
                            </span>
                            @if ($owner->store_owner_name)<span>Owner: {{ $owner->store_owner_name }}</span>@endif
                        </p>
                    </div>
                </div>
                @if ($owner->store_bio)
                    <p class="mt-5 max-w-3xl whitespace-pre-line break-words text-sm leading-7 text-slate-300">{{ $owner->store_bio }}</p>
                @endif
                @php($viewer = auth()->user())
                {{-- Admins have no buyer chat: on their own page the button opens their Live chat menu. --}}
                @php($canChat = ! $viewer?->is_admin)
                @php($whatsapp = $owner->storeWhatsappUrl())
                @if ($whatsapp || $canChat || $viewer->is($owner) || $viewer->is_super_admin || $owner->store_channel_url)
                    <div class="mt-5 flex flex-wrap gap-2 md:gap-2.5">
                        @if ($whatsapp)
                            <a class="btn min-h-11 rounded-full px-3.5 md:px-5" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3H13a8.5 8.5 0 0 1 8 8v.5Z" /></svg>Hubungi Owner</a>
                        @elseif ($canChat)
                            <button type="button" class="btn min-h-11 rounded-full px-3.5 md:px-5" data-chat-owner="{{ $owner->chatKey() }}" data-chat-owner-name="{{ $owner->storeName() }}" data-chat-owner-online="{{ $owner->isOnline() ? '1' : '0' }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3H13a8.5 8.5 0 0 1 8 8v.5Z" /></svg>Hubungi Owner</button>
                        @elseif ($viewer->is($owner) || $viewer->is_super_admin)
                            <a class="btn min-h-11 rounded-full px-3.5 md:px-5" href="{{ route('admin.chat', $viewer->is($owner) || $owner->is_super_admin ? [] : ['tab' => 'owner']) }}">Buka Live chat admin</a>
                        @endif
                        @if ($owner->store_channel_url)
                            <a class="btn-secondary min-h-11 rounded-full px-3.5 md:px-5" href="{{ $owner->store_channel_url }}" target="_blank" rel="noopener noreferrer">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="2" /><path d="M8 16a5.5 5.5 0 0 1 0-8M16 8a5.5 5.5 0 0 1 0 8M5 19a10 10 0 0 1 0-14M19 5a10 10 0 0 1 0 14" /></svg>Saluran WhatsApp</a>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        <section class="mt-10" aria-labelledby="owner-products">
            <h2 id="owner-products" class="mb-4 text-xl font-black tracking-tight md:text-2xl">{{ $accounts->total() }} produk tersedia</h2>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 xl:grid-cols-4">
                @forelse ($accounts as $account)
                    @include('catalog.account-card', ['account' => $account])
                @empty
                    <p class="panel col-span-full p-10 text-center text-sm text-slate-400">Belum ada produk yang tersedia di toko ini.</p>
                @endforelse
            </div>
            <div class="mt-8">{{ $accounts->links() }}</div>
        </section>
    </div>
@endsection
