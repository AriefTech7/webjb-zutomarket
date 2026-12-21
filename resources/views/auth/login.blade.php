{{-- Admin sign-in: a full-screen page of its own (no site header, see layouts/app), always dark. Styles: .login-* in app.css. --}}
@extends('layouts.app')
@section('title', 'Login admin')
@section('content')
    @php
        $socialIcons = [
            'IG' => 'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4ZM16 11.4a4 4 0 1 1-7.9 1.2 4 4 0 0 1 7.9-1.2ZM17.5 6.5h.01',
            'TIKTOK' => 'M14 3v11.5a4 4 0 1 1-4-4M14 3a5.5 5.5 0 0 0 5.5 5.5',
            'YOUTUBE' => 'M5 5.5h14a2.5 2.5 0 0 1 2.5 2.5v8a2.5 2.5 0 0 1-2.5 2.5H5A2.5 2.5 0 0 1 2.5 16V8A2.5 2.5 0 0 1 5 5.5ZM10 9v6l5-3-5-3Z',
            'FB' => 'M15 3h-2a4 4 0 0 0-4 4v3H6v4h3v7h4v-7h3l1-4h-4V7.5a.5.5 0 0 1 .5-.5H15V3Z',
            'LINK' => 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7',
        ];
        $socials = \App\Models\ContactLink::where('group', 'social')->orderBy('sort_order')->orderBy('id')->limit(5)->get();
    @endphp
    <section class="login">
        @foreach (['login-lines-left', 'login-lines-right'] as $lines)
            <svg class="login-lines {{ $lines }}" viewBox="0 0 420 800" preserveAspectRatio="none" fill="none" stroke="currentColor" aria-hidden="true" focusable="false">
                @for ($i = 0; $i < 9; $i++)
                    <path vector-effect="non-scaling-stroke" d="M{{ 40 + $i * 26 }} -10C{{ 150 + $i * 20 }} 110 {{ -30 + $i * 30 }} 210 {{ 70 + $i * 22 }} 330S{{ 190 + $i * 14 }} 520 {{ 60 + $i * 27 }} 620S{{ 20 + $i * 32 }} 740 {{ 130 + $i * 24 }} 810" />
                @endfor
            </svg>
        @endforeach
        <div class="login-card">
            <header class="login-top">
                <a href="{{ route('catalog') }}"><img src="{{ asset('images/zuto-wordmark.webp') }}" alt="{{ \App\Models\Setting::valueFor('store_name') }}" width="1199" height="422"></a>
                <nav aria-label="Navigasi">
                    <a href="{{ route('catalog') }}">Home</a>
                    <a href="{{ route('catalog.all') }}">Katalog</a>
                    <a href="{{ route('about') }}">Tentang</a>
                </nav>
            </header>
            <div class="login-body">
                <form method="POST" action="{{ route('login') }}" class="login-form">
                    @csrf
                    <h1>Selamat datang!</h1>
                    <p class="login-sub">Khusus admin. Kamu pembeli? <a href="{{ route('account.login') }}">Masuk di sini</a></p>
                    @include('layouts.flash', ['flashClass' => 'mt-5'])
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" class="field min-h-12" value="{{ old('username') }}" required maxlength="50" autocomplete="username" autocapitalize="none" autofocus placeholder="Masukkan username">
                    <label for="password">Password</label>
                    @include('auth.partials.password-field', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password', 'placeholder' => 'Masukkan password'])
                    <div class="login-options">
                        <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya</label>
                        <button type="button" aria-expanded="false" aria-controls="login-help" data-login-help>Lupa password?</button>
                    </div>
                    <p id="login-help" class="login-help" hidden>Minta super admin membuatkan password baru untukmu di menu Akun admin.</p>
                    <button class="login-submit">Masuk</button>
                </form>
                <div class="login-art">
                    <div class="login-circle"><img src="{{ asset('images/zuto-maskot.webp') }}" alt="" width="1199" height="1220"></div>
                    @if ($socials->isNotEmpty())
                        <ul class="login-socials" aria-label="Sosmed">
                            @foreach ($socials as $social)
                                {{-- noreferrer: the address of the admin area must not leak to other sites. --}}
                                <li><a href="{{ $social->url() }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social->title }}" title="{{ $social->title }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="{{ $socialIcons[$social->badgeLabel()] ?? $socialIcons['LINK'] }}" /></svg></a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
