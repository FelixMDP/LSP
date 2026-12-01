<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman login menampilkan GIF dan mempertahankan form login', function () {
    $this->get(route('login.form'))
        ->assertOk()
        ->assertSee('images/mental-health-check-in.gif')
        ->assertSee('Animasi ilustrasi buku terbuka dari Seize the Awkward')
        ->assertSee('GIF oleh Seize the Awkward')
        ->assertSee('action="'.route('login').'"', false)
        ->assertDontSee('Masuk sebagai')
        ->assertDontSee('name="login_as"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false);
});

test('halaman daftar tidak menampilkan GIF dan tetap menyediakan form registrasi', function () {
    $this->get(route('register.form'))
        ->assertOk()
        ->assertDontSee('mental-health-check-in.gif')
        ->assertSee('action="'.route('register').'"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="nik"', false)
        ->assertSee('name="password_confirmation"', false);
});

test('GIF yang digunakan tersedia di folder aset publik', function () {
    expect(file_exists(public_path('images/mental-health-check-in.gif')))->toBeTrue();
});
