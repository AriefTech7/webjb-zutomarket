{{-- Admin sign-in: a full-screen page of its own (no site header, see layouts/app), always dark. Styles: .login-* in app.css. --}}
@extends('layouts.app')
@section('title', 'Login admin')
@section('content')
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
                <a href="{{ route('catalog') }}" class="logo-shine" style="--logo-url: url('{{ asset('images/zuto-wordmark.webp') }}')"><img src="{{ asset('images/zuto-wordmark.webp') }}" alt="{{ \App\Models\Setting::valueFor('store_name') }}" width="1199" height="422"></a>
            </header>
            <div class="login-body">
                <form method="POST" action="{{ route('login') }}" class="login-form">
                    @csrf
                    <h1>Selamat datang!</h1>
                    {{-- A wave runs through the letters; screen readers get the sentence once, as plain text. --}}
                    <p class="login-sub">
                        <span class="sr-only">Lancar terus rezekinya boss</span>
                        <span aria-hidden="true">@foreach (mb_str_split('Lancar terus rezekinya boss') as $letter)<span class="login-letter" style="--i: {{ $loop->index }}">{{ $letter }}</span>@endforeach</span>
                    </p>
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
                </div>
            </div>
        </div>
    </section>
@endsection
