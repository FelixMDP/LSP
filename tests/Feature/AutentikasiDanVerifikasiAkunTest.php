<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create([
        'name' => 'Admin Penguji',
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);

    $this->peserta = User::factory()->create([
        'name' => 'Peserta Penguji',
        'role' => 'peserta',
        'status_akun' => 'pending',
    ]);

    $this->peserta->profilPeserta()->create([
        'nik' => '1111111111111111',
        'no_telepon' => '081234567890',
        'alamat' => 'Alamat Pengujian',
    ]);
});

test('peserta dapat registrasi dan profilnya tersimpan dengan status pending', function () {
    $response = $this->post(route('register'), [
        'name' => 'Peserta Baru',
        'email' => 'baru@example.test',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
        'nik' => '2222222222222222',
        'no_telepon' => '081234567891',
        'alamat' => 'Alamat Baru',
    ]);

    $response->assertRedirect(route('register.form'));

    $this->assertDatabaseHas('users', [
        'name' => 'Peserta Baru',
        'email' => 'baru@example.test',
        'role' => 'peserta',
        'status_akun' => 'pending',
    ]);

    $this->assertDatabaseHas('profil_peserta', [
        'nik' => '2222222222222222',
        'no_telepon' => '081234567891',
        'alamat' => 'Alamat Baru',
    ]);

    expect(Hash::check(
        'Password123',
        User::query()->where('email', 'baru@example.test')->value('password')
    ))->toBeTrue();
});

test('registrasi mengembalikan validasi ketika email dipakai request bersamaan', function () {
    $email = 'race-email@example.test';
    $competitorInserted = false;

    DB::listen(function (QueryExecuted $query) use (&$competitorInserted, $email): void {
        if (
            $competitorInserted
            || ! str_contains($query->sql, 'profil_peserta')
            || ! str_contains($query->sql, 'nik')
        ) {
            return;
        }

        $competitorInserted = true;
        $competitor = User::factory()->create(['email' => $email]);
        $competitor->profilPeserta()->create([
            'nik' => '3333333333333333',
            'no_telepon' => '081234567892',
            'alamat' => 'Alamat request bersamaan',
        ]);
    });

    $this->from(route('register.form'))
        ->post(route('register'), [
            'name' => 'Peserta Race',
            'email' => $email,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'nik' => '4444444444444444',
            'no_telepon' => '081234567893',
            'alamat' => 'Alamat peserta',
        ])
        ->assertRedirect(route('register.form'))
        ->assertSessionHasErrors('email');

    expect($competitorInserted)->toBeTrue();
    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseMissing('profil_peserta', [
        'nik' => '4444444444444444',
    ]);
});

test('registrasi mengembalikan validasi ketika NIK dipakai request bersamaan', function () {
    $nik = '5555555555555555';
    $competitorInserted = false;

    DB::listen(function (QueryExecuted $query) use (&$competitorInserted, $nik): void {
        if (
            $competitorInserted
            || ! str_contains($query->sql, 'profil_peserta')
            || ! str_contains($query->sql, 'nik')
        ) {
            return;
        }

        $competitorInserted = true;
        $competitor = User::factory()->create(['email' => 'race-nik@example.test']);
        $competitor->profilPeserta()->create([
            'nik' => $nik,
            'no_telepon' => '081234567892',
            'alamat' => 'Alamat request bersamaan',
        ]);
    });

    $this->from(route('register.form'))
        ->post(route('register'), [
            'name' => 'Peserta Race',
            'email' => 'unique-race-nik@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'nik' => $nik,
            'no_telepon' => '081234567893',
            'alamat' => 'Alamat peserta',
        ])
        ->assertRedirect(route('register.form'))
        ->assertSessionHasErrors('nik');

    expect($competitorInserted)->toBeTrue();
    $this->assertDatabaseMissing('users', [
        'email' => 'unique-race-nik@example.test',
    ]);
    $this->assertDatabaseCount('profil_peserta', 2);
});

test('registrasi membatasi request berulang dari alamat yang sama', function () {
    foreach (range(1, 6) as $number) {
        $response = $this->post(route('register'), [
            'name' => "Peserta Rate Limit {$number}",
            'email' => "rate-limit-{$number}@example.test",
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'nik' => str_pad((string) $number, 16, '0', STR_PAD_LEFT),
            'no_telepon' => '081234567893',
            'alamat' => 'Alamat peserta',
        ]);

        if ($number < 6) {
            $response->assertRedirect(route('register.form'));
        } else {
            $response->assertTooManyRequests();
        }
    }

    $this->assertDatabaseCount('users', 7);
});

test('registrasi menolak email yang sudah digunakan', function () {
    $this->from(route('register.form'))
        ->post(route('register'), [
            'name' => 'Peserta Duplikat',
            'email' => $this->peserta->email,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'nik' => '2222222222222222',
            'no_telepon' => '081234567891',
            'alamat' => 'Alamat Baru',
        ])
        ->assertRedirect(route('register.form'))
        ->assertSessionHasErrors('email');
});

test('registrasi menolak NIK yang sudah digunakan', function () {
    $this->from(route('register.form'))
        ->post(route('register'), [
            'name' => 'Peserta Duplikat',
            'email' => 'nik-duplikat@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'nik' => '1111111111111111',
            'no_telepon' => '081234567891',
            'alamat' => 'Alamat Baru',
        ])
        ->assertRedirect(route('register.form'))
        ->assertSessionHasErrors('nik');
});

test('registrasi menolak konfirmasi kata sandi yang tidak cocok', function () {
    $this->from(route('register.form'))
        ->post(route('register'), [
            'name' => 'Peserta Baru',
            'email' => 'baru@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password456',
            'nik' => '2222222222222222',
            'no_telepon' => '081234567891',
            'alamat' => 'Alamat Baru',
        ])
        ->assertRedirect(route('register.form'))
        ->assertSessionHasErrors('password');
});

test('peserta dengan akun diterima dapat login ke dashboard', function () {
    $pesertaDiterima = User::factory()->create([
        'email' => 'diterima@example.test',
        'password' => 'password',
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->get(route('login.peserta'))
        ->assertRedirect(route('login.form'));

    $this->get(route('login.form'))
        ->assertOk()
        ->assertSee('Masuk ke akun')
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertDontSee('Masuk sebagai')
        ->assertDontSee('name="login_as"', false)
        ->assertSee('data-history-back');

    $this->post(route('login'), [
        'email' => $pesertaDiterima->email,
        'password' => 'password',
    ])
        ->assertRedirect(route('peserta.dashboard'));

    $this->assertAuthenticatedAs($pesertaDiterima);
});

test('login admin menggunakan form umum dan role akun menentukan dashboard', function () {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'password',
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);

    $this->get(route('login.admin'))
        ->assertRedirect(route('login.form'));

    $this->get(route('login.form'))
        ->assertOk()
        ->assertDontSee('Masuk sebagai')
        ->assertDontSee('name="login_as"', false);

    $this->from(route('login.form'))
        ->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('peserta yang menunggu verifikasi diarahkan ke status akun saat login', function () {
    $this->post(route('login'), [
        'email' => $this->peserta->email,
        'password' => 'password',
    ])
        ->assertRedirect(route('peserta.status'));

    $this->assertAuthenticatedAs($this->peserta);
});

test('login menolak kata sandi yang salah', function () {
    $this->from(route('login.form'))
        ->post(route('login'), [
            'email' => $this->peserta->email,
            'password' => 'bukan-password-benar',
        ])
        ->assertRedirect(route('login.form'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('peserta yang login dapat logout', function () {
    $this->actingAs($this->peserta)
        ->post(route('logout'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('success');

    $this->assertGuest();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Masuk')
        ->assertDontSee('Keluar');
});

test('admin yang login dapat logout dan kembali ke beranda', function () {
    $this->actingAs($this->admin)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('admin dapat melihat peserta pending beserta profilnya', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.verifikasi-akun.index'))
        ->assertOk()
        ->assertSee($this->peserta->name)
        ->assertSee('1111111111111111');
});

test('daftar verifikasi akun membatasi hasil menjadi sepuluh per halaman', function () {
    foreach (range(1, 12) as $number) {
        $peserta = User::factory()->create([
            'name' => sprintf('Peserta Halaman %02d', $number),
            'role' => 'peserta',
            'status_akun' => 'pending',
        ]);
        $peserta->profilPeserta()->create([
            'nik' => str_pad((string) (6000000000000000 + $number), 16, '0', STR_PAD_LEFT),
            'no_telepon' => '081234567890',
            'alamat' => 'Alamat daftar verifikasi',
        ]);
        $peserta->forceFill([
            'created_at' => now()->addSeconds($number),
            'updated_at' => now()->addSeconds($number),
        ])->save();
    }

    $pageSatu = $this->actingAs($this->admin)
        ->get(route('admin.verifikasi-akun.index'))
        ->assertOk()
        ->assertSee('pagination-wrap')
        ->assertSee('dapat digeser horizontal')
        ->assertSee('Peserta Halaman 12')
        ->assertDontSee('Peserta Halaman 01');

    expect(substr_count($pageSatu->getContent(), 'data-table-row'))->toBe(10);

    $pageDua = $this->get(route('admin.verifikasi-akun.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Peserta Halaman 01');

    expect(substr_count($pageDua->getContent(), 'data-table-row'))->toBe(3);

    $this->get(route('admin.verifikasi-akun.index', ['search' => 'Peserta Halaman']))
        ->assertOk()
        ->assertSee('search=Peserta')
        ->assertSee('page=2');
});

test('admin dapat menerima pendaftaran akun dan sistem mencatat verifikator', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.verifikasi-akun.terima', $this->peserta))
        ->assertRedirect(route('admin.verifikasi-akun.index'));

    $this->assertDatabaseHas('users', [
        'id' => $this->peserta->id,
        'status_akun' => 'diterima',
        'verified_by' => $this->admin->id,
    ]);

    expect($this->peserta->fresh()->verified_at)->not->toBeNull();
});

test('admin dapat menolak akun dengan alasan dan identitas verifikator', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.verifikasi-akun.tolak', $this->peserta), [
            'alasan_penolakan' => 'Data identitas belum sesuai.',
        ])
        ->assertRedirect(route('admin.verifikasi-akun.index'));

    $this->assertDatabaseHas('users', [
        'id' => $this->peserta->id,
        'status_akun' => 'ditolak',
        'alasan_penolakan' => 'Data identitas belum sesuai.',
        'verified_by' => $this->admin->id,
    ]);

    expect($this->peserta->fresh()->verified_at)->not->toBeNull();
});

test('alasan penolakan akun wajib diisi', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.verifikasi-akun.index'))
        ->post(route('admin.verifikasi-akun.tolak', $this->peserta), [
            'alasan_penolakan' => '',
        ])
        ->assertRedirect(route('admin.verifikasi-akun.index'))
        ->assertSessionHasErrors('alasan_penolakan');
});

test('peserta tidak dapat mengakses route verifikasi akun admin', function () {
    $this->actingAs($this->peserta)
        ->get(route('admin.verifikasi-akun.index'))
        ->assertForbidden();

    $this->post(route('admin.verifikasi-akun.terima', $this->peserta))
        ->assertForbidden();
});

test('akun yang sudah diverifikasi tidak dapat diproses kembali', function () {
    $this->peserta->update(['status_akun' => 'diterima']);

    $this->actingAs($this->admin)
        ->post(route('admin.verifikasi-akun.terima', $this->peserta))
        ->assertNotFound();
});

test('admin dapat mencari akun peserta berdasarkan NIK tanpa menampilkan yang tidak cocok', function () {
    $pesertaLain = User::factory()->create([
        'name' => 'Peserta Lain',
        'role' => 'peserta',
        'status_akun' => 'pending',
    ]);
    $pesertaLain->profilPeserta()->create([
        'nik' => '2222222222222222',
        'no_telepon' => '081234567891',
        'alamat' => 'Alamat peserta lain',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.verifikasi-akun.index', ['search' => '1111111111111111']))
        ->assertOk()
        ->assertSee($this->peserta->name)
        ->assertSee('value="1111111111111111"', false)
        ->assertDontSee($pesertaLain->name);
});

test('admin dapat melihat riwayat akun diterima dan ditolak melalui filter status', function () {
    $pesertaDiterima = User::factory()->create([
        'name' => 'Peserta Diterima',
        'role' => 'peserta',
        'status_akun' => 'diterima',
        'verified_by' => $this->admin->id,
        'verified_at' => now(),
    ]);
    $pesertaDitolak = User::factory()->create([
        'name' => 'Peserta Ditolak',
        'role' => 'peserta',
        'status_akun' => 'ditolak',
        'alasan_penolakan' => 'Dokumen belum lengkap.',
        'verified_by' => $this->admin->id,
        'verified_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.verifikasi-akun.index', ['status' => 'diterima']))
        ->assertOk()
        ->assertSee($pesertaDiterima->name)
        ->assertDontSee($this->peserta->name)
        ->assertDontSee($pesertaDitolak->name);

    $this->get(route('admin.verifikasi-akun.index', ['status' => 'semua']))
        ->assertOk()
        ->assertSee($this->peserta->name)
        ->assertSee($pesertaDiterima->name)
        ->assertSee($pesertaDitolak->name)
        ->assertSee('Dokumen belum lengkap.');
});
