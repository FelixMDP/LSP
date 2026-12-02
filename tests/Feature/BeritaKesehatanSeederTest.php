<?php

use App\Models\BeritaKesehatan;
use App\Models\User;
use Database\Seeders\BeritaKesehatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('configured health news can be seeded repeatably and shown on public and participant pages', function () {
    $this->seed(BeritaKesehatanSeeder::class);

    $articles = config('berita-kesehatan');

    expect(BeritaKesehatan::query()->count())->toBe(count($articles));

    foreach ($articles as $article) {
        $this->assertDatabaseHas('berita_kesehatan', [
            'title' => $article['judul'],
            'source_url' => $article['url'],
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($articles[0]['judul']);

    $participant = User::factory()->create([
        'role' => 'peserta',
        'status_akun' => 'diterima',
    ]);

    $this->actingAs($participant)
        ->get(route('peserta.dashboard'))
        ->assertOk()
        ->assertSee($articles[0]['judul']);

    $this->seed(BeritaKesehatanSeeder::class);

    expect(BeritaKesehatan::query()->count())->toBe(count($articles));
});
