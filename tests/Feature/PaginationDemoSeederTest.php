<?php

use App\Models\JadwalVaksinasi;
use App\Models\Pembayaran;
use App\Models\PendaftaranVaksinasi;
use App\Models\Pengumuman;
use App\Models\ProfilPeserta;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\PaginationDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Config::set('vaksinasi.biaya', 500000);
    Storage::fake('local');
});

test('pagination demo seeder creates 20 records per admin list and payment history, repeatably', function () {
    $this->seed(PaginationDemoSeeder::class);

    expect(User::query()->where('role', 'admin')->count())->toBe(1)
        ->and(User::query()->where('email', 'admin@vaksinasi.test')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'rudi.hartono@example.test')->exists())->toBeFalse()
        ->and(User::query()->where('role', 'peserta')->count())->toBe(61)
        ->and(ProfilPeserta::query()->count())->toBe(61)
        ->and(JadwalVaksinasi::query()->count())->toBe(40)
        ->and(PendaftaranVaksinasi::query()->where('status_pendaftaran', PendaftaranVaksinasi::STATUS_PENDING)->count())->toBe(20)
        ->and(PendaftaranVaksinasi::query()->where('status_pendaftaran', PendaftaranVaksinasi::STATUS_DITERIMA)->count())->toBe(20)
        ->and(PendaftaranVaksinasi::query()->where('status_pendaftaran', PendaftaranVaksinasi::STATUS_KEDALUWARSA)->count())->toBe(20)
        ->and(Pembayaran::query()->where('status_pembayaran', Pembayaran::STATUS_PENDING)->count())->toBe(20)
        ->and(Pembayaran::query()->where('status_pembayaran', Pembayaran::STATUS_DITOLAK)->count())->toBe(20)
        ->and(Pengumuman::query()->count())->toBe(20);

    expect(Storage::disk('local')->exists('bukti-pembayaran/contoh/bukti-01.pdf'))->toBeTrue();
    $this->assertDatabaseHas('users', [
        'name' => 'Budi Setiawan',
        'email' => 'budi.setiawan@example.test',
    ]);
    expect(Pengumuman::query()->where('judul', 'like', '%Pagination%')->count())->toBe(0)
        ->and(Pengumuman::query()->where('isi', 'like', '%pagination%')->count())->toBe(0);

    $this->seed(PaginationDemoSeeder::class);

    expect(User::query()->count())->toBe(62)
        ->and(ProfilPeserta::query()->count())->toBe(61)
        ->and(JadwalVaksinasi::query()->count())->toBe(40)
        ->and(PendaftaranVaksinasi::query()->count())->toBe(60)
        ->and(Pembayaran::query()->count())->toBe(40)
        ->and(Pengumuman::query()->count())->toBe(20);
});

test('pagination demo seeder refuses to run outside local and testing environments', function () {
    app()->instance('env', 'production');

    expect(fn () => app(PaginationDemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Pagination demo data can only be seeded');

    $this->assertDatabaseCount('users', 0);
});

test('admin status history lists paginate across accounts registrations and payments', function () {
    $this->seed(PaginationDemoSeeder::class);
    $admin = User::query()->where('email', 'admin@vaksinasi.test')->firstOrFail();

    $this->actingAs($admin);

    $firstAccountPage = $this->get(route('admin.verifikasi-akun.index', ['status' => 'semua']))
        ->assertOk()
        ->assertSee('status=semua')
        ->assertSee('page=2');
    expect(substr_count($firstAccountPage->getContent(), 'data-table-row'))->toBe(10);

    $firstRegistrationPage = $this->get(route('admin.pendaftaran.index', ['status' => 'semua']))
        ->assertOk()
        ->assertSee('status=semua')
        ->assertSee('page=2');
    expect(substr_count($firstRegistrationPage->getContent(), 'data-table-row'))->toBe(10);

    $firstPaymentPage = $this->get(route('admin.pembayaran.index', ['status' => 'semua']))
        ->assertOk()
        ->assertSee('status=semua')
        ->assertSee('page=2');
    expect(substr_count($firstPaymentPage->getContent(), 'data-table-row'))->toBe(10);

    foreach ([
        route('admin.verifikasi-akun.index', ['status' => 'semua', 'page' => 2]),
        route('admin.pendaftaran.index', ['status' => 'semua', 'page' => 2]),
        route('admin.pembayaran.index', ['status' => 'semua', 'page' => 2]),
    ] as $pageUrl) {
        $pageTwo = $this->get($pageUrl)->assertOk();

        expect(substr_count($pageTwo->getContent(), 'data-table-row'))->toBe(10);
    }
});

test('pagination demo seeder normalizes older sample names announcements and payment proofs', function () {
    $this->seed(AdminSeeder::class);
    $admin = User::query()->where('email', 'admin@vaksinasi.test')->firstOrFail();
    $legacyAdmin = User::factory()->create([
        'name' => 'Rudi Hartono',
        'email' => 'rudi.hartono@example.test',
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);
    $legacyParticipant = User::factory()->create([
        'name' => 'Peserta Pagination Pending 01',
        'email' => 'pagination.pending.01@vaksinsehat.test',
        'role' => 'peserta',
        'status_akun' => 'pending',
        'verified_by' => $legacyAdmin->getKey(),
    ]);
    $legacyAnnouncement = Pengumuman::query()->create([
        'admin_id' => $legacyAdmin->getKey(),
        'judul' => 'Pengumuman uji pagination 01',
        'isi' => 'Data contoh untuk pagination.',
    ]);
    $legacyProofPath = 'pagination-demo/payment-proof-01.pdf';
    Storage::disk('local')->put($legacyProofPath, "%PDF-1.4\n% Old sample receipt.\n%%EOF\n");
    $jadwal = JadwalVaksinasi::query()->create([
        'tanggal' => today()->addDays(3),
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota' => 10,
    ]);
    $pendaftaran = $jadwal->pendaftaran()->create([
        'user_id' => $legacyParticipant->getKey(),
        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
        'verified_by' => $legacyAdmin->getKey(),
    ]);
    $legacyPayment = $pendaftaran->pembayaran()->create([
        'jumlah_pembayaran' => 500000,
        'bukti_pembayaran' => $legacyProofPath,
        'status_pembayaran' => Pembayaran::STATUS_PENDING,
        'verified_by' => $legacyAdmin->getKey(),
    ]);

    $this->seed(PaginationDemoSeeder::class);

    $legacyParticipant->refresh();
    $legacyPayment->refresh();
    $legacyAnnouncement->refresh();

    expect($legacyParticipant->name)->toBe('Abdul Hadi')
        ->and($legacyParticipant->email)->toBe('abdul.hadi.01@example.test')
        ->and($legacyParticipant->getAttribute('verified_by'))->toBe($admin->getKey())
        ->and($legacyPayment->getAttribute('verified_by'))->toBe($admin->getKey())
        ->and($legacyAnnouncement->getAttribute('admin_id'))->toBe($admin->getKey())
        ->and($legacyAnnouncement->getAttribute('judul'))->toBe('Pemberitahuan Pelayanan Vaksinasi')
        ->and($legacyPayment->bukti_pembayaran)->toBe('bukti-pembayaran/contoh/bukti-lama-01.pdf');

    $this->assertDatabaseMissing('users', [
        'email' => 'rudi.hartono@example.test',
    ]);
    expect(User::query()->where('role', 'admin')->count())->toBe(1);
    expect(Storage::disk('local')->exists($legacyProofPath))->toBeFalse()
        ->and(Storage::disk('local')->exists($legacyPayment->bukti_pembayaran))->toBeTrue();
    expect(User::query()->where('name', 'like', '%Pagination%')->count())->toBe(0)
        ->and(User::query()->where('email', 'like', '%pagination%')->count())->toBe(0)
        ->and(Pengumuman::query()->where('judul', 'like', '%pagination%')->count())->toBe(0)
        ->and(Pengumuman::query()->where('isi', 'like', '%pagination%')->count())->toBe(0)
        ->and(Pembayaran::query()->where('bukti_pembayaran', 'like', '%pagination%')->count())->toBe(0);
});
