<?php

use App\Models\JadwalVaksinasi;
use App\Models\Pembayaran;
use App\Models\PendaftaranVaksinasi;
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
        ->assertSee('images/vaksinsehat-logo.jpg')
        ->assertSee('Akun peserta')
        ->assertSee('Jadwal vaksinasi')
        ->assertSee('Pendaftaran')
        ->assertSee('Pembayaran')
        ->assertSee('Pengumuman')
        ->assertSee('aria-current="page"', false)
        ->assertSee('data-sidebar-toggle', false)
        ->assertSee('panel-topbar__date', false)
        ->assertDontSee('sidebar-notification')
        ->assertDontSee('dashboard-hero');
});

test('sidebar admin menunjukkan jumlah antrean verifikasi yang belum selesai', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);

    User::factory()->count(2)->create([
        'role' => 'peserta',
        'status_akun' => 'pending',
    ]);

    $peserta = User::factory()->count(5)->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);
    $jadwal = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 8,
    ]);

    foreach ([0, 1] as $index) {
        $jadwal->pendaftaran()->create([
            'user_id' => $peserta[$index]->id,
            'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
        ]);
    }

    foreach ([2, 3, 4] as $index) {
        $pendaftaran = $jadwal->pendaftaran()->create([
            'user_id' => $peserta[$index]->id,
            'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
        ]);
        $pendaftaran->pembayaran()->create([
            'jumlah_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti-pembayaran/contoh.png',
            'status_pembayaran' => $index === 4
                ? Pembayaran::STATUS_DITERIMA
                : Pembayaran::STATUS_PENDING,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Akun peserta, 2 menunggu verifikasi', false)
        ->assertSee('Pendaftaran, 2 menunggu verifikasi', false)
        ->assertSee('Pembayaran, 2 menunggu verifikasi', false);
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
        ->assertDontSee('Pendaftaran</span>')
        ->assertSee('panel-topbar__date', false)
        ->assertDontSee('sidebar-notification')
        ->assertDontSee('dashboard-hero');
});

test('sidebar peserta menampilkan antrean pribadi dan tidak menghitung milik peserta lain', function () {
    $pesertaPendaftaran = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);
    $pesertaLain = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);
    $pesertaPembayaran = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);
    $jadwal = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 5,
    ]);

    $jadwal->pendaftaran()->create([
        'user_id' => $pesertaPendaftaran->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);
    $jadwal->pendaftaran()->create([
        'user_id' => $pesertaLain->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);

    $pendaftaranPembayaran = $jadwal->pendaftaran()->create([
        'user_id' => $pesertaPembayaran->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
    ]);
    $pendaftaranPembayaran->pembayaran()->create([
        'jumlah_pembayaran' => 50000,
        'bukti_pembayaran' => 'bukti-pembayaran/contoh.png',
        'status_pembayaran' => Pembayaran::STATUS_PENDING,
    ]);

    $this->actingAs($pesertaPendaftaran)
        ->get(route('peserta.dashboard'))
        ->assertOk()
        ->assertSee('Jadwal vaksinasi, 1 menunggu persetujuan', false)
        ->assertDontSee('Pembayaran, 1 menunggu verifikasi', false);

    $this->actingAs($pesertaPembayaran)
        ->get(route('peserta.dashboard'))
        ->assertOk()
        ->assertSee('Pembayaran, 1 menunggu verifikasi', false)
        ->assertDontSee('Jadwal vaksinasi, 1 menunggu persetujuan', false);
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
