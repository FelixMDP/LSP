@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-layout auth-layout--login">
        <figure class="auth-illustration">
            <img
                src="{{ asset('images/mental-health-check-in.gif') }}"
                alt="Animasi ilustrasi buku terbuka dari Seize the Awkward"
                width="768"
                height="768"
            >
            <figcaption>
                <strong>Checking In</strong>
                <span>GIF oleh Seize the Awkward</span>
            </figcaption>
        </figure>

        <section class="form-card auth-form-card">
            <span class="eyebrow">Akses akun</span>
            <h1>Masuk ke akun</h1>
            <p class="form-intro">Gunakan email dan kata sandi yang terdaftar.</p>

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <button class="button" type="submit">Masuk</button>
            </form>

            <p class="muted auth-form-link">
                Belum punya akun peserta?
                <a href="{{ route('register.form') }}">Daftar sekarang</a>
            </p>
        </section>
    </div>
@endsection
