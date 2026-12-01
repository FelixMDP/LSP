<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin melihat sidebar dengan menu admin dan logo vaksinasi', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Navigasi Panel Admin', false)
        ->assertSee('images/vaksin-sehat-logo.svg')
        ->assertSee('Akun peserta')
        ->assertSee('Jadwal vaksinasi')
        ->assertSee('Pendaftaran')
        ->assertSee('Pembayaran')
        ->assertSee('Pengumuman')
        ->assertSee('aria-current="page"', false)
        ->assertSee('data-sidebar-toggle', false);
});

test('peserta diterima melihat sidebar menu peserta tanpa menu admin', function () {
    $peserta = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->actingAs($peserta)
        ->get(route('peserta.dashboard'))
        ->assertOk()
        ->assertSee('Navigasi Portal Peserta', false)
        ->assertSee('Jadwal vaksinasi')
        ->assertSee('Pembayaran')
        ->assertSee('Pengumuman')
        ->assertDontSee('Akun peserta')
        ->assertDontSee('Pendaftaran</span>');
});

test('pengunjung publik tetap menggunakan navigasi utama dan tidak melihat sidebar', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('aria-controls="site-navigation"', false)
        ->assertDontSee('data-app-sidebar', false);
});

test('peserta yang belum diterima tidak mendapatkan sidebar fitur peserta', function () {
    $peserta = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'pending',
    ]);

    $this->actingAs($peserta)
        ->get(route('peserta.status'))
        ->assertOk()
        ->assertDontSee('data-app-sidebar', false)
        ->assertSee('Status akun');
});
