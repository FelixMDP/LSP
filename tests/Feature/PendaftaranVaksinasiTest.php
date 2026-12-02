<?php

use App\Models\JadwalVaksinasi;
use App\Models\PendaftaranVaksinasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->peserta = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->jadwal = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(2),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 2,
    ]);
});

test('peserta dapat melihat jadwal mendatang dan sisa kuotanya', function () {
    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertSee($this->jadwal->tanggal->format('d-m-Y'))
        ->assertSee('Pilih jadwal');
});

test('daftar jadwal peserta membatasi hasil menjadi sepuluh per halaman', function () {
    foreach (range(3, 13) as $day) {
        JadwalVaksinasi::query()->create([
            'tanggal' => today()->addDays($day),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'kuota' => 2,
        ]);
    }

    $pageSatu = $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertSee('pagination-wrap');

    expect(substr_count($pageSatu->getContent(), 'data-table-row'))->toBe(10);

    $pageDua = $this->get(route('peserta.jadwal.index', ['page' => 2]))
        ->assertOk();

    expect(substr_count($pageDua->getContent(), 'data-table-row'))->toBe(2);
});

test('peserta dapat mendaftar dan status pendaftaran menjadi pending', function () {
    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $this->jadwal->id,
        ])
        ->assertRedirect(route('peserta.jadwal.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftaran_vaksinasi', [
        'user_id' => $this->peserta->id,
        'jadwal_id' => $this->jadwal->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);
});

test('peserta tidak dapat mendaftar dua kali pada jadwal yang sama', function () {
    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $this->jadwal->id,
        ])
        ->assertRedirect();

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $this->jadwal->id,
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('jadwal_id');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 1);
});

test('peserta dapat mendaftar ulang pada jadwal yang sama setelah pendaftaran ditolak', function () {
    $this->jadwal->pendaftaran()->create([
        'user_id' => $this->peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITOLAK,
        'alasan_penolakan' => 'Silakan pilih jadwal kembali.',
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertSee('value="'.$this->jadwal->id.'"', false)
        ->assertSee('Pilih jadwal')
        ->assertDontSee('Sudah mendaftar');

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $this->jadwal->id,
    ])
        ->assertRedirect(route('peserta.jadwal.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftaran_vaksinasi', [
        'user_id' => $this->peserta->id,
        'jadwal_id' => $this->jadwal->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITOLAK,
    ]);
    $this->assertDatabaseHas('pendaftaran_vaksinasi', [
        'user_id' => $this->peserta->id,
        'jadwal_id' => $this->jadwal->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);
    $this->assertDatabaseCount('pendaftaran_vaksinasi', 2);
});

test('pendaftaran aktif pada jadwal yang sudah lewat tidak menghalangi pendaftaran baru', function () {
    $jadwalPendingLama = JadwalVaksinasi::query()->create([
        'tanggal' => today()->subDays(5),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 2,
    ]);
    $jadwalDiterimaLama = JadwalVaksinasi::query()->create([
        'tanggal' => today()->subDays(4),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 2,
    ]);

    $jadwalPendingLama->pendaftaran()->create([
        'user_id' => $this->peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);
    $pendaftaranDiterimaLama = $jadwalDiterimaLama->pendaftaran()->create([
        'user_id' => $this->peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
    ]);
    $pendaftaranDiterimaLama->pembayaran()->create([
        'jumlah_pembayaran' => 500000,
        'bukti_pembayaran' => 'bukti-pembayaran/belum-diverifikasi.pdf',
        'status_pembayaran' => 'pending',
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertDontSee('Anda sudah memiliki pendaftaran aktif')
        ->assertSee('Pilih jadwal');

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $this->jadwal->id,
    ])
        ->assertRedirect(route('peserta.jadwal.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 3);
    $this->assertDatabaseHas('pendaftaran_vaksinasi', [
        'id' => $pendaftaranDiterimaLama->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
    ]);
    $this->assertDatabaseHas('pendaftaran_vaksinasi', [
        'user_id' => $this->peserta->id,
        'jadwal_id' => $this->jadwal->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);
});

test('peserta tidak dapat memiliki pendaftaran aktif pada dua jadwal berbeda', function () {
    $jadwalLain = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '13:00:00',
        'kuota' => 2,
    ]);

    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $this->jadwal->id,
        ])
        ->assertRedirect();

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $jadwalLain->id,
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('jadwal_id');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 1);
    $this->assertDatabaseMissing('pendaftaran_vaksinasi', [
        'user_id' => $this->peserta->id,
        'jadwal_id' => $jadwalLain->id,
    ]);
});

test('daftar jadwal memberi tahu peserta bahwa pendaftaran aktif membatasi pemilihan jadwal lain', function () {
    $jadwalLain = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '13:00:00',
        'kuota' => 2,
    ]);

    $this->jadwal->pendaftaran()->create([
        'user_id' => $this->peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertSee('Anda sudah memiliki pendaftaran aktif')
        ->assertSee('Selesaikan pendaftaran aktif dahulu')
        ->assertDontSee('type="submit">Pilih jadwal</button>', false);
});

test('pendaftaran yang sudah diterima tetap mencegah peserta memilih jadwal lain', function () {
    $jadwalLain = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '13:00:00',
        'kuota' => 2,
    ]);

    $this->jadwal->pendaftaran()->create([
        'user_id' => $this->peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
    ]);

    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $jadwalLain->id,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('jadwal_id');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 1);
});

test('peserta dapat mendaftar pada jadwal lain setelah pendaftaran sebelumnya kedaluwarsa', function () {
    $jadwalLain = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '13:00:00',
        'kuota' => 2,
    ]);

    $this->jadwal->pendaftaran()->create([
        'user_id' => $this->peserta->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_KEDALUWARSA,
    ]);

    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $jadwalLain->id,
        ])
        ->assertRedirect(route('peserta.jadwal.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftaran_vaksinasi', [
        'user_id' => $this->peserta->id,
        'jadwal_id' => $jadwalLain->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);
});

test('kuota penuh menolak pendaftaran tambahan', function () {
    $this->jadwal->update(['kuota' => 1]);

    $pesertaLain = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->jadwal->pendaftaran()->create([
        'user_id' => $pesertaLain->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
    ]);

    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $this->jadwal->id,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('jadwal_id');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 1);
});

test('pendaftaran yang ditolak tidak menggunakan kuota', function () {
    $this->jadwal->update(['kuota' => 1]);

    $pesertaLain = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->jadwal->pendaftaran()->create([
        'user_id' => $pesertaLain->id,
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITOLAK,
    ]);

    $this->actingAs($this->peserta)
        ->post(route('peserta.jadwal.store'), [
            'jadwal_id' => $this->jadwal->id,
        ])
        ->assertRedirect(route('peserta.jadwal.index'))
        ->assertSessionHas('success');

    expect($this->jadwal->pendaftaranAktif()->count())->toBe(1);
});

test('jadwal yang sudah lewat tidak ditampilkan dan tidak bisa dipilih', function () {
    $jadwalLampau = JadwalVaksinasi::query()->create([
        'tanggal' => today()->subDay(),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 2,
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertDontSee($jadwalLampau->tanggal->format('d-m-Y'));

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $jadwalLampau->id,
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('jadwal_id');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 0);
});

test('jadwal hari ini yang waktu selesai sudah lewat tidak ditampilkan dan tidak bisa dipilih', function () {
    $waktuJadwalSelesai = now('Asia/Jakarta')->subMinute();
    $jadwalLampau = JadwalVaksinasi::query()->create([
        'tanggal' => $waktuJadwalSelesai->toDateString(),
        'jam_mulai' => $waktuJadwalSelesai->copy()->subHour()->format('H:i:s'),
        'jam_selesai' => $waktuJadwalSelesai->format('H:i:s'),
        'kuota' => 2,
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertOk()
        ->assertDontSee('value="'.$jadwalLampau->id.'"', false);

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $jadwalLampau->id,
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('jadwal_id');

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 0);
});

test('akun peserta yang belum diterima tidak dapat membuka fitur jadwal', function () {
    $this->peserta->update(['status_akun' => 'pending']);

    $this->actingAs($this->peserta)
        ->get(route('peserta.jadwal.index'))
        ->assertRedirect(route('peserta.status'));

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $this->jadwal->id,
    ])
        ->assertRedirect(route('peserta.status'));

    $this->assertDatabaseCount('pendaftaran_vaksinasi', 0);
});

test('admin tidak dapat menggunakan route pendaftaran peserta', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);

    $this->actingAs($admin)
        ->get(route('peserta.jadwal.index'))
        ->assertForbidden();

    $this->post(route('peserta.jadwal.store'), [
        'jadwal_id' => $this->jadwal->id,
    ])
        ->assertForbidden();
});
