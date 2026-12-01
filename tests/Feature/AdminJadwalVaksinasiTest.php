<?php

use App\Models\JadwalVaksinasi;
use App\Models\PendaftaranVaksinasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);
});

test('admin dapat membuka form input dan daftar jadwal mendatang', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.jadwal.index'))
        ->assertOk()
        ->assertSee('Input jadwal vaksinasi')
        ->assertSee('Kuota tersedia')
        ->assertSee('Jadwal mendatang')
        ->assertSee(route('admin.jadwal.store'));
});

test('admin dapat menambahkan jadwal vaksinasi', function () {
    $tanggal = today()->addDays(3)->toDateString();

    $this->actingAs($this->admin)
        ->post(route('admin.jadwal.store'), [
            'tanggal' => $tanggal,
            'jam_mulai' => '08:30',
            'jam_selesai' => '12:30',
            'kuota' => 40,
        ])
        ->assertRedirect(route('admin.jadwal.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('jadwal_vaksinasi', [
        'tanggal' => $tanggal.' 00:00:00',
        'jam_mulai' => '08:30:00',
        'jam_selesai' => '12:30:00',
        'kuota' => 40,
    ]);
});

test('admin melihat kuota tersisa dan status ketersediaan jadwal', function () {
    $jadwalTersedia = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(2),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 2,
    ]);
    $jadwalPenuh = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '13:00:00',
        'kuota' => 1,
    ]);
    $peserta = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);
    $jadwalPenuh->pendaftaran()->create([
        'user_id' => $peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.jadwal.index'))
        ->assertOk()
        ->assertSee($jadwalTersedia->tanggal->format('d-m-Y'))
        ->assertSee('2 dari 2 tempat')
        ->assertSee($jadwalPenuh->tanggal->format('d-m-Y'))
        ->assertSee('0 dari 1 tempat')
        ->assertSee('Tersedia')
        ->assertSee('Penuh');
});

test('jadwal dengan waktu selesai sebelum atau sama dengan waktu mulai ditolak', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.jadwal.index'))
        ->post(route('admin.jadwal.store'), [
            'tanggal' => today()->addDays(3)->toDateString(),
            'jam_mulai' => '12:00',
            'jam_selesai' => '12:00',
            'kuota' => 40,
        ])
        ->assertRedirect(route('admin.jadwal.index'))
        ->assertSessionHasErrors('jam_selesai');

    $this->assertDatabaseCount('jadwal_vaksinasi', 0);
});

test('jadwal bertanggal lampau ditolak', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.jadwal.index'))
        ->post(route('admin.jadwal.store'), [
            'tanggal' => today()->subDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kuota' => 40,
        ])
        ->assertRedirect(route('admin.jadwal.index'))
        ->assertSessionHasErrors('tanggal');

    $this->assertDatabaseCount('jadwal_vaksinasi', 0);
});

test('jadwal dengan tanggal dan waktu yang sama tidak dapat ditambahkan dua kali', function () {
    $tanggal = today()->addDays(3)->toDateString();
    JadwalVaksinasi::query()->create([
        'tanggal' => $tanggal,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 40,
    ]);

    $this->actingAs($this->admin)
        ->from(route('admin.jadwal.index'))
        ->post(route('admin.jadwal.store'), [
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kuota' => 50,
        ])
        ->assertRedirect(route('admin.jadwal.index'))
        ->assertSessionHasErrors('tanggal');

    $this->assertDatabaseCount('jadwal_vaksinasi', 1);
});

test('peserta tidak dapat mengakses pengelolaan jadwal admin', function () {
    $peserta = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->actingAs($peserta)
        ->get(route('admin.jadwal.index'))
        ->assertForbidden();

    $this->post(route('admin.jadwal.store'), [
        'tanggal' => today()->addDays(3)->toDateString(),
        'jam_mulai' => '08:00',
        'jam_selesai' => '12:00',
        'kuota' => 40,
    ])
        ->assertForbidden();

    $this->assertDatabaseCount('jadwal_vaksinasi', 0);
});
