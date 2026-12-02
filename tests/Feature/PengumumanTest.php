<?php

use App\Models\BeritaKesehatan;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'status_akun' => 'diterima',
    ]);

    $this->peserta = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);
});

test('admin dapat membuat pengumuman dan tercatat sebagai pembuat', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pengumuman.store'), [
            'judul' => 'Jadwal vaksinasi',
            'isi' => 'Peserta diminta datang tepat waktu.',
        ])
        ->assertRedirect(route('admin.pengumuman.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pengumuman', [
        'admin_id' => $this->admin->id,
        'judul' => 'Jadwal vaksinasi',
        'isi' => 'Peserta diminta datang tepat waktu.',
        'media_path' => null,
    ]);
});

test('admin dapat mengunggah gambar sebagai media tambahan pengumuman', function () {
    $media = UploadedFile::fake()->create('jadwal-vaksin.jpg', 100, 'image/jpeg');

    $this->actingAs($this->admin)
        ->post(route('admin.pengumuman.store'), [
            'judul' => 'Jadwal vaksinasi',
            'isi' => 'Peserta diminta datang tepat waktu.',
            'media' => $media,
        ])
        ->assertRedirect(route('admin.pengumuman.index'));

    $pengumuman = Pengumuman::query()->where('judul', 'Jadwal vaksinasi')->firstOrFail();

    expect(str_starts_with($pengumuman->media_mime_type, 'image/'))->toBeTrue();
    expect(Storage::disk('public')->exists($pengumuman->media_path))->toBeTrue();
});

test('admin dapat mengubah pengumuman', function () {
    $mediaPath = 'pengumuman/media-tetap.png';
    Storage::disk('public')->put($mediaPath, 'gambar');
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Judul awal',
        'isi' => 'Isi awal',
        'media_path' => $mediaPath,
        'media_mime_type' => 'image/png',
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.pengumuman.update', $pengumuman), [
            'judul' => 'Judul diperbarui',
            'isi' => 'Isi diperbarui',
        ])
        ->assertRedirect(route('admin.pengumuman.index'));

    $this->assertDatabaseHas('pengumuman', [
        'id' => $pengumuman->id,
        'judul' => 'Judul diperbarui',
        'isi' => 'Isi diperbarui',
        'media_path' => $mediaPath,
    ]);
    expect(Storage::disk('public')->exists($mediaPath))->toBeTrue();
});

test('admin dapat mengganti media pengumuman dengan video dan media lama dihapus', function () {
    $mediaPathLama = 'pengumuman/media-lama.png';
    Storage::disk('public')->put($mediaPathLama, 'gambar lama');
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Judul awal',
        'isi' => 'Isi awal',
        'media_path' => $mediaPathLama,
        'media_mime_type' => 'image/png',
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.pengumuman.update', $pengumuman), [
            'judul' => 'Judul diperbarui',
            'isi' => 'Isi diperbarui',
            'media' => UploadedFile::fake()->create('video-vaksin.mp4', 100, 'video/mp4'),
        ])
        ->assertRedirect(route('admin.pengumuman.index'));

    $pengumuman->refresh();

    expect($pengumuman->media_mime_type)->toBe('video/mp4');
    expect($pengumuman->media_path)->not->toBe($mediaPathLama);
    expect(Storage::disk('public')->exists($mediaPathLama))->toBeFalse();
    expect(Storage::disk('public')->exists($pengumuman->media_path))->toBeTrue();

    $this->actingAs($this->peserta)
        ->get(route('peserta.pengumuman.show', $pengumuman))
        ->assertOk()
        ->assertSee('<video controls preload="metadata" playsinline>', false)
        ->assertSee('type="video/mp4"', false);
});

test('admin dapat menghapus pengumuman', function () {
    $mediaPath = 'pengumuman/untuk-dihapus.png';
    Storage::disk('public')->put($mediaPath, 'gambar');
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Pengumuman lama',
        'isi' => 'Isi lama',
        'media_path' => $mediaPath,
        'media_mime_type' => 'image/png',
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.pengumuman.destroy', $pengumuman))
        ->assertRedirect(route('admin.pengumuman.index'));

    $this->assertDatabaseMissing('pengumuman', [
        'id' => $pengumuman->id,
    ]);
    expect(Storage::disk('public')->exists($mediaPath))->toBeFalse();
});

test('peserta dapat melihat daftar pengumuman dan kontennya di-escape', function () {
    Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Informasi penting',
        'isi' => '<script>alert(1)</script>',
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.pengumuman.index'))
        ->assertOk()
        ->assertSee('Informasi penting')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('kartu pengumuman peserta membuka halaman detail secara langsung', function () {
    $mediaPath = 'pengumuman/info-vaksin.png';
    Storage::disk('public')->put($mediaPath, 'gambar');
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Informasi vaksin terbaru',
        'isi' => 'Silakan membaca informasi berikut.',
        'media_path' => $mediaPath,
        'media_mime_type' => 'image/png',
    ]);
    $detailUrl = route('peserta.pengumuman.show', $pengumuman);

    $this->actingAs($this->peserta)
        ->get(route('peserta.pengumuman.index'))
        ->assertOk()
        ->assertSee($detailUrl)
        ->assertSee('class="content-card announcement-card"', false)
        ->assertSee('src="/storage/'.$mediaPath.'"', false)
        ->assertDontSee('data-announcement-open', false)
        ->assertDontSee('<dialog', false);

    $this->get($detailUrl)
        ->assertOk()
        ->assertSee('announcement-detail-page', false)
        ->assertSee('Informasi vaksin terbaru')
        ->assertSee('Silakan membaca informasi berikut.')
        ->assertSee('src="/storage/'.$mediaPath.'"', false);
});

test('pengumuman publik membuka halaman detail tanpa login', function () {
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Informasi publik vaksin',
        'isi' => 'Detail pengumuman dapat dibaca tanpa login.',
    ]);

    $this->get(route('pengumuman.show', $pengumuman))
        ->assertOk()
        ->assertSee('announcement-detail-page', false)
        ->assertSee('Informasi publik vaksin')
        ->assertSee('Detail pengumuman dapat dibaca tanpa login.')
        ->assertSee(route('home'));
});

test('dashboard peserta menampilkan pengumuman terbaru dan tautan ke daftar lengkap', function () {
    $pengumumanLama = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Pengumuman lama',
        'isi' => 'Informasi lama.',
    ]);
    $pengumumanLama->created_at = now()->subDays(2);
    $pengumumanLama->save();

    $pengumumanTerbaru = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Pengumuman terbaru',
        'isi' => 'Informasi yang perlu diketahui peserta.',
    ]);

    foreach ([2, 3] as $nomor) {
        Pengumuman::query()->create([
            'admin_id' => $this->admin->id,
            'judul' => 'Info dashboard '.$nomor,
            'isi' => 'Informasi tambahan.',
        ]);
    }

    $this->actingAs($this->peserta)
        ->get(route('peserta.dashboard'))
        ->assertOk()
        ->assertSee('Pengumuman untuk Anda')
        ->assertSee('Pengumuman terbaru')
        ->assertSee(route('peserta.pengumuman.show', $pengumumanTerbaru))
        ->assertDontSee('data-announcement-open', false)
        ->assertDontSee('<dialog', false)
        ->assertSee('data-dashboard-date')
        ->assertDontSee('data-dashboard-greeting')
        ->assertDontSee('dashboard-hero')
        ->assertDontSee('dashboard-hero__art')
        ->assertDontSee('dashboard-hero__greeting-mark')
        ->assertDontSee('✦')
        ->assertDontSee('Pengumuman lama')
        ->assertSee(route('peserta.pengumuman.index'))
        ->assertSee('data-slide-carousel')
        ->assertSee('Berita seputar imunisasi dan penyakit')
        ->assertSee('Kemenkes soroti risiko KLB campak')
        ->assertSee('KLB polio tipe 2 berakhir')
        ->assertSee('data-slide-next')
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('data-announcement-slide')
        ->assertDontSee('data-history-back');
});

test('beranda publik menampilkan pengumuman terbaru tanpa login', function () {
    $pengumumanLama = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Berita publik lama',
        'isi' => 'Informasi terdahulu.',
    ]);
    $pengumumanLama->created_at = now()->subDays(3);
    $pengumumanLama->save();

    $pengumumanTerbaru = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Info vaksinasi terbaru',
        'isi' => 'Periksa jadwal sebelum datang ke lokasi.',
    ]);

    foreach ([2, 3] as $nomor) {
        Pengumuman::query()->create([
            'admin_id' => $this->admin->id,
            'judul' => 'Kabar publik '.$nomor,
            'isi' => 'Informasi vaksinasi terkini.',
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Pengumuman terbaru')
        ->assertSee('Info vaksinasi terbaru')
        ->assertSee('Berita seputar imunisasi dan penyakit')
        ->assertSee('Kemenkes soroti risiko KLB campak')
        ->assertDontSee('Berita publik lama')
        ->assertSee(route('pengumuman.show', $pengumumanTerbaru))
        ->assertSee('Persiapkan vaksinasi dengan nyaman');
});

test('dashboard admin menampilkan ringkasan pengumuman terbaru', function () {
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Pengumuman untuk dashboard admin',
        'isi' => 'Ringkasan informasi terbaru.',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pengumuman yang sudah dibagikan')
        ->assertSee('data-dashboard-date')
        ->assertDontSee('data-dashboard-greeting')
        ->assertDontSee('dashboard-hero')
        ->assertDontSee('dashboard-hero__art')
        ->assertDontSee('dashboard-hero__greeting-mark')
        ->assertDontSee('✦')
        ->assertSee('Pengumuman untuk dashboard admin')
        ->assertSee(route('pengumuman.show', $pengumuman))
        ->assertSee(route('admin.pengumuman.index'))
        ->assertDontSee('data-history-back');
});

test('kartu pengumuman admin membuka detail dan aksi edit hapus tetap tersedia', function () {
    $mediaPath = 'pengumuman/preview-video.webm';
    Storage::disk('public')->put($mediaPath, 'video');
    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Pengumuman dari halaman admin',
        'isi' => 'Informasi yang diumumkan.',
        'media_path' => $mediaPath,
        'media_mime_type' => 'video/webm',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.pengumuman.index'))
        ->assertOk()
        ->assertSee('<table class="announcement-admin-table">', false)
        ->assertSee('>Media<', false)
        ->assertSee('>Aksi<', false)
        ->assertSee(route('pengumuman.show', $pengumuman))
        ->assertSee(route('admin.pengumuman.edit', $pengumuman))
        ->assertSee(route('admin.pengumuman.destroy', $pengumuman))
        ->assertSee('<video controls preload="metadata" playsinline>', false)
        ->assertSee('type="video/webm"', false)
        ->assertDontSee('autoplay', false);
});

test('dashboard peserta menampilkan berita harian yang sudah tersimpan', function () {
    $tanggal = now('Asia/Jakarta')->toDateString();

    BeritaKesehatan::query()->create([
        'published_on' => $tanggal,
        'category' => 'Imunisasi',
        'title' => 'Berita imunisasi hari ini',
        'summary' => 'Ringkasan berita terbaru tentang imunisasi.',
        'context' => 'Informasi ini bersifat edukatif.',
        'source_name' => 'Kementerian Kesehatan RI',
        'source_url' => 'https://www.kemkes.go.id/berita-imunisasi-hari-ini',
        'search_suggestions' => '<div class="search-suggestions">Google Search</div>',
        'source_published_at' => $tanggal,
    ]);

    $this->actingAs($this->peserta)
        ->get(route('peserta.dashboard'))
        ->assertOk()
        ->assertSee('Berita imunisasi hari ini')
        ->assertSee('https://www.kemkes.go.id/berita-imunisasi-hari-ini')
        ->assertSee('Google Search')
        ->assertDontSee('KLB polio tipe 2 berakhir');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Berita imunisasi hari ini')
        ->assertSee('https://www.kemkes.go.id/berita-imunisasi-hari-ini')
        ->assertSee('Google Search');
});

test('judul dan isi pengumuman wajib diisi', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.pengumuman.create'))
        ->post(route('admin.pengumuman.store'), [
            'judul' => '',
            'isi' => '',
        ])
        ->assertRedirect(route('admin.pengumuman.create'))
        ->assertSessionHasErrors(['judul', 'isi']);

    $this->assertDatabaseCount('pengumuman', 0);
});

test('media pengumuman menolak tipe file yang tidak didukung', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.pengumuman.create'))
        ->post(route('admin.pengumuman.store'), [
            'judul' => 'Pengumuman media',
            'isi' => 'Informasi untuk peserta.',
            'media' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.pengumuman.create'))
        ->assertSessionHasErrors('media');

    $this->assertDatabaseCount('pengumuman', 0);
});

test('media pengumuman dibatasi hingga 20 MB', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.pengumuman.create'))
        ->post(route('admin.pengumuman.store'), [
            'judul' => 'Pengumuman media',
            'isi' => 'Informasi untuk peserta.',
            'media' => UploadedFile::fake()->create('video-vaksin.mp4', 20481, 'video/mp4'),
        ])
        ->assertRedirect(route('admin.pengumuman.create'))
        ->assertSessionHasErrors('media');

    $this->assertDatabaseCount('pengumuman', 0);
});

test('peserta tidak dapat mengakses route pengelolaan pengumuman admin', function () {
    $this->actingAs($this->peserta)
        ->get(route('admin.pengumuman.index'))
        ->assertForbidden();

    $this->post(route('admin.pengumuman.store'), [
        'judul' => 'Tidak berhak',
        'isi' => 'Konten',
    ])
        ->assertForbidden();
});

test('admin tidak menggunakan halaman pengumuman peserta', function () {
    $this->actingAs($this->admin)
        ->get(route('peserta.pengumuman.index'))
        ->assertForbidden();

    $pengumuman = Pengumuman::query()->create([
        'admin_id' => $this->admin->id,
        'judul' => 'Tidak untuk admin',
        'isi' => 'Detail peserta.',
    ]);

    $this->get(route('peserta.pengumuman.show', $pengumuman))
        ->assertForbidden();
});
