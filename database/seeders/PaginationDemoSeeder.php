<?php

namespace Database\Seeders;

use App\Models\JadwalVaksinasi;
use App\Models\Pembayaran;
use App\Models\PendaftaranVaksinasi;
use App\Models\Pengumuman;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PaginationDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Pagination demo data can only be seeded in local or testing environments.');
        }

        $paymentAmount = config('vaksinasi.biaya');

        if (! \is_int($paymentAmount) || $paymentAmount < 1) {
            throw new RuntimeException('Set VAKSINASI_BIAYA before seeding pagination demo data.');
        }

        $admin = User::query()->where('email', 'admin@vaksinasi.test')->first();

        if ($admin === null) {
            $this->call(AdminSeeder::class);
            $admin = User::query()->where('email', 'admin@vaksinasi.test')->firstOrFail();
        }

        if ($admin->getAttribute('role') !== 'admin') {
            throw new RuntimeException('The configured admin account must have the admin role.');
        }

        DB::transaction(function () use ($admin, $paymentAmount): void {
            $this->normalizeLegacySampleData();
            $this->removeDemoAdmin($admin);

            $pendingNames = [
                'Agus Saputra',
                'Andi Pratama',
                'Budi Santoso',
                'Citra Lestari',
                'Dewi Anggraini',
                'Eko Prasetyo',
                'Fajar Hidayat',
                'Fitri Handayani',
                'Galih Ramadhan',
                'Hana Maharani',
                'Indra Kurniawan',
                'Joko Susilo',
                'Kartika Putri',
                'Lina Marlina',
                'Muhammad Rizky Maulana',
                'Nanda Permata',
                'Oki Setiawan',
                'Putri Amelia',
                'Rina Safitri',
                'Sari Wulandari',
            ];

            foreach ($pendingNames as $index => $name) {
                $number = $index + 1;
                $this->participant(
                    $this->demoEmail($name),
                    $name,
                    'pending',
                    1000 + $number
                );
            }

            $historyParticipant = $this->participant(
                $this->demoEmail('Budi Setiawan'),
                'Budi Setiawan',
                'diterima',
                4001
            );

            $registrationNames = [
                'Aditya Nugraha',
                'Alif Firmansyah',
                'Arman Hakim',
                'Bayu Pamungkas',
                'Dimas Saputra',
                'Doni Kurnia',
                'Farhan Akbar',
                'Gilang Ramadhan',
                'Hendra Wijaya',
                'Iqbal Fauzi',
                'Kurniawan Putra',
                'Miftahul Huda',
                'Niko Setiawan',
                'Reza Pahlevi',
                'Satria Nugroho',
                'Taufik Hidayat',
                'Umar Faruq',
                'Wahyu Firmansyah',
                'Yoga Pratama',
                'Zainal Abidin',
            ];

            $paymentNames = [
                'Anisa Rahmawati',
                'Ayu Puspitasari',
                'Bella Novita',
                'Clara Amelia',
                'Desi Fitriana',
                'Eka Novia',
                'Farah Nabila',
                'Gita Permatasari',
                'Indah Sari',
                'Intan Pertiwi',
                'Jihan Safira',
                'Kania Maharani',
                'Laila Khairunnisa',
                'Maya Salsabila',
                'Nadia Oktaviani',
                'Nisa Aulia',
                'Nur Aisyah',
                'Rani Puspita',
                'Shinta Dewi',
                'Vina Anggraini',
            ];

            foreach ($registrationNames as $index => $registrationName) {
                $number = $index + 1;
                $futureDate = CarbonImmutable::now('Asia/Jakarta')
                    ->addYears(2)
                    ->startOfYear()
                    ->addDays($number + 5);
                $schedule = $this->schedule(
                    $futureDate->toDateString(),
                    '10:00:00',
                    '11:00:00'
                );

                $registrationParticipant = $this->participant(
                    $this->demoEmail($registrationName),
                    $registrationName,
                    'diterima',
                    2000 + $number
                );

                $schedule->pendaftaran()->updateOrCreate(
                    ['user_id' => $registrationParticipant->getKey()],
                    [
                        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
                        'alasan_penolakan' => null,
                        'verified_by' => null,
                        'verified_at' => null,
                    ]
                );

                $paymentName = $paymentNames[$index];
                $paymentParticipant = $this->participant(
                    $this->demoEmail($paymentName),
                    $paymentName,
                    'diterima',
                    3000 + $number
                );

                $paymentRegistration = $schedule->pendaftaran()->updateOrCreate(
                    ['user_id' => $paymentParticipant->getKey()],
                    [
                        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
                        'alasan_penolakan' => null,
                        'verified_by' => $admin->getKey(),
                        'verified_at' => now(),
                    ]
                );

                $proofPath = \sprintf('bukti-pembayaran/contoh/bukti-%02d.pdf', $number);
                Storage::disk('local')->put(
                    $proofPath,
                    "%PDF-1.4\n% Bukti pembayaran simulasi {$number}.\n%%EOF\n"
                );

                $paymentRegistration->pembayaran()->updateOrCreate(
                    [],
                    [
                        'jumlah_pembayaran' => $paymentAmount,
                        'bukti_pembayaran' => $proofPath,
                        'status_pembayaran' => Pembayaran::STATUS_PENDING,
                        'alasan_penolakan' => null,
                        'verified_by' => null,
                        'verified_at' => null,
                    ]
                );

                $pastDate = CarbonImmutable::now('Asia/Jakarta')
                    ->subYear()
                    ->startOfYear()
                    ->addDays($number);
                $pastSchedule = $this->schedule(
                    $pastDate->toDateString(),
                    '08:00:00',
                    '12:00:00'
                );

                $expiredRegistration = $pastSchedule->pendaftaran()->updateOrCreate(
                    ['user_id' => $historyParticipant->getKey()],
                    [
                        'status_pendaftaran' => PendaftaranVaksinasi::STATUS_KEDALUWARSA,
                        'alasan_penolakan' => null,
                        'verified_by' => null,
                        'verified_at' => null,
                    ]
                );

                $paymentDeadline = CarbonImmutable::parse(
                    $pastDate->toDateString().' 12:00:00',
                    'Asia/Jakarta'
                );

                $expiredRegistration->pembayaran()->updateOrCreate(
                    [],
                    [
                        'jumlah_pembayaran' => $paymentAmount,
                        'bukti_pembayaran' => null,
                        'status_pembayaran' => Pembayaran::STATUS_DITOLAK,
                        'alasan_penolakan' => 'Pembayaran ditolak karena bukti belum dikirim hingga jadwal vaksinasi berakhir.',
                        'verified_by' => null,
                        'verified_at' => $paymentDeadline,
                    ]
                );
            }

            $announcements = [
                ['Informasi Jadwal Vaksinasi', 'Silakan periksa tanggal dan waktu vaksinasi yang tercantum pada detail pendaftaran Anda.'],
                ['Persiapan Sebelum Vaksinasi', 'Pastikan data diri dan dokumen yang diperlukan sudah siap sebelum datang ke lokasi pelayanan.'],
                ['Persyaratan Pendaftaran Peserta', 'Gunakan data identitas yang sesuai dengan akun saat melakukan pendaftaran vaksinasi.'],
                ['Perubahan Jam Pelayanan', 'Periksa kembali informasi jadwal sebelum berangkat karena jam pelayanan dapat mengalami penyesuaian.'],
                ['Pengingat Jadwal Vaksinasi', 'Peserta diharapkan hadir sesuai waktu yang tertera pada jadwal yang telah dikonfirmasi.'],
                ['Informasi Lokasi Pelayanan', 'Lokasi pelayanan dapat dilihat pada detail jadwal vaksinasi di akun peserta.'],
                ['Panduan Setelah Vaksinasi', 'Ikuti arahan petugas kesehatan setelah menerima vaksinasi dan sampaikan jika merasa kurang sehat.'],
                ['Pendaftaran Vaksinasi Dibuka', 'Peserta dengan akun terverifikasi dapat memilih jadwal yang masih memiliki kuota.'],
                ['Informasi Kuota Vaksinasi', 'Ketersediaan kuota diperbarui mengikuti jumlah pendaftaran yang telah masuk.'],
                ['Pelayanan Vaksinasi Akhir Pekan', 'Silakan cek daftar jadwal untuk mengetahui ketersediaan pelayanan pada akhir pekan.'],
                ['Persiapan Dokumen Peserta', 'Bawa identitas yang digunakan saat mendaftar untuk membantu proses pemeriksaan data.'],
                ['Ketentuan di Lokasi Pelayanan', 'Peserta diminta menjaga ketertiban dan mengikuti petunjuk petugas selama berada di lokasi.'],
                ['Konfirmasi Pendaftaran Vaksinasi', 'Status pendaftaran dapat diperiksa melalui halaman pendaftaran pada akun peserta.'],
                ['Informasi Pembayaran Vaksinasi', 'Informasi nominal dan tata cara pembayaran tersedia setelah pendaftaran disetujui.'],
                ['Pengunggahan Bukti Pembayaran', 'Pastikan bukti pembayaran yang diunggah dapat dibaca dengan jelas dan sesuai ketentuan.'],
                ['Pembaruan Informasi Pelayanan', 'Periksa halaman pengumuman secara berkala untuk mendapatkan informasi pelayanan terbaru.'],
                ['Mohon Hadir Tepat Waktu', 'Datang sesuai jadwal yang telah dipilih agar proses pelayanan dapat berjalan dengan tertib.'],
                ['Penyesuaian Jadwal Peserta', 'Jika jadwal berubah, periksa status pendaftaran dan informasi terbaru pada akun Anda.'],
                ['Informasi Hari Libur Pelayanan', 'Jadwal pelayanan pada hari libur mengikuti informasi yang ditampilkan pada daftar jadwal.'],
                ['Layanan Informasi Peserta', 'Hubungi petugas melalui kanal informasi resmi apabila memerlukan bantuan terkait pendaftaran.'],
            ];

            foreach ($announcements as $index => [$title, $content]) {
                $legacyTitle = \sprintf('Pengumuman Demo Pagination %02d', $index + 1);
                $announcement = Pengumuman::query()
                    ->where('admin_id', $admin->getKey())
                    ->whereIn('judul', [$legacyTitle, $title])
                    ->first();

                if ($announcement === null) {
                    Pengumuman::query()->create([
                        'admin_id' => $admin->getKey(),
                        'judul' => $title,
                        'isi' => $content,
                    ]);

                    continue;
                }

                $announcement->update([
                    'judul' => $title,
                    'isi' => $content,
                ]);
            }
        });

        $this->command?->info('Sample data seeded: 20 pending accounts, 20 pending registrations, 20 pending payments, 20 announcements, and 20 payment-history entries.');
        $this->command?->line('Admin account: admin@vaksinasi.test (managed by AdminSeeder).');
        $this->command?->line('Participant payment history: budi.setiawan@example.test / Demo12345!');
    }

    private function removeDemoAdmin(User $admin): void
    {
        $demoAdmin = User::query()
            ->where('email', 'rudi.hartono@example.test')
            ->first();

        if ($demoAdmin === null) {
            return;
        }

        if ($demoAdmin->getAttribute('role') !== 'admin') {
            throw new RuntimeException('The legacy demo account is not an admin and cannot be removed safely.');
        }

        if ($demoAdmin->profilPeserta()->exists() || $demoAdmin->pendaftaranVaksinasi()->exists()) {
            throw new RuntimeException('The legacy demo admin has participant records and cannot be removed safely.');
        }

        $demoAdminId = $demoAdmin->getKey();
        $adminId = $admin->getKey();

        User::query()
            ->where('verified_by', $demoAdminId)
            ->update(['verified_by' => $adminId]);
        PendaftaranVaksinasi::query()
            ->where('verified_by', $demoAdminId)
            ->update(['verified_by' => $adminId]);
        Pembayaran::query()
            ->where('verified_by', $demoAdminId)
            ->update(['verified_by' => $adminId]);
        Pengumuman::query()
            ->where('admin_id', $demoAdminId)
            ->update(['admin_id' => $adminId]);

        if (! $demoAdmin->delete()) {
            throw new RuntimeException('The legacy demo admin could not be removed.');
        }
    }

    private function demoEmail(string $name): string
    {
        return Str::slug($name, '.').'@example.test';
    }

    private function normalizeLegacySampleData(): void
    {
        $legacyParticipants = [
            'pending' => [
                'Abdul Hadi',
                'Aisyah Nuraini',
                'Arif Wibowo',
                'Bagus Santoso',
                'Cahya Pratama',
                'Dian Permata',
                'Erlangga Saputra',
                'Fikri Ramadhan',
                'Gina Maharani',
                'Hani Puspita',
                'Irfan Maulana',
                'Jihan Lestari',
                'Kiki Amelia',
                'Lukman Hakim',
                'Mira Oktaviani',
                'Naufal Hidayat',
                'Omar Faruq',
                'Puspa Wulandari',
                'Rafi Firmansyah',
                'Siti Rahmawati',
            ],
            'approved' => [
                'Adit Prakoso',
                'Bella Safitri',
                'Candra Wijaya',
                'Dewi Pertiwi',
                'Evan Setiawan',
                'Fina Oktaviani',
                'Gita Anggraini',
                'Hendra Kusuma',
                'Imam Fauzi',
                'Jihan Maulida',
                'Kharisma Putri',
                'Laila Safira',
                'Mira Maharani',
                'Nanda Fitriani',
                'Oki Kurnia',
                'Pandu Nugroho',
                'Rafi Saputra',
                'Salsa Amalia',
                'Tari Wulandari',
                'Wira Pratama',
            ],
        ];

        foreach ($legacyParticipants as $group => $names) {
            foreach ($names as $index => $name) {
                $number = $index + 1;
                $legacyEmail = \sprintf(
                    'pagination.%s.%02d@vaksinsehat.test',
                    $group,
                    $number
                );
                $participant = User::query()->where('email', $legacyEmail)->first();

                if ($participant === null) {
                    continue;
                }

                $email = Str::slug($name, '.').\sprintf('.%02d@example.test', $number);
                $participant->update([
                    'name' => $name,
                    'email' => $email,
                ]);
            }
        }

        $legacyAnnouncementContent = [
            ['Pemberitahuan Pelayanan Vaksinasi', 'Silakan periksa jadwal dan informasi pelayanan sebelum datang ke lokasi vaksinasi.'],
            ['Cek Jadwal Vaksinasi Anda', 'Tanggal dan waktu pelayanan tercantum pada detail pendaftaran peserta.'],
            ['Dokumen Identitas Peserta', 'Bawa identitas yang digunakan saat mendaftar untuk membantu pemeriksaan data.'],
            ['Informasi Waktu Pelayanan', 'Datang sesuai jam pelayanan yang tertera pada jadwal yang telah dikonfirmasi.'],
            ['Ketentuan Kehadiran Peserta', 'Peserta diharapkan hadir tepat waktu dan mengikuti arahan petugas di lokasi.'],
            ['Persiapan Sebelum Menerima Vaksin', 'Pastikan data diri telah sesuai dan sampaikan informasi kesehatan kepada petugas.'],
            ['Konsultasi dengan Petugas Kesehatan', 'Tanyakan kepada petugas apabila membutuhkan informasi terkait pelayanan vaksinasi.'],
            ['Pilihan Jadwal yang Tersedia', 'Peserta dapat memilih jadwal yang masih memiliki kuota melalui akun masing-masing.'],
            ['Informasi Ketersediaan Kuota', 'Kuota jadwal menyesuaikan jumlah pendaftaran yang telah dikonfirmasi.'],
            ['Jadwal Pelayanan Akhir Pekan', 'Periksa daftar jadwal untuk mengetahui pelayanan yang tersedia pada akhir pekan.'],
            ['Pemeriksaan Data Peserta', 'Pastikan nama dan informasi identitas pada akun sudah benar sebelum mendaftar.'],
            ['Ketertiban di Ruang Tunggu', 'Mohon menjaga ketertiban dan mengikuti petunjuk petugas selama menunggu pelayanan.'],
            ['Pembaruan Status Pengajuan', 'Status pendaftaran dapat diperiksa melalui halaman pendaftaran pada akun peserta.'],
            ['Pembayaran setelah Pendaftaran Disetujui', 'Informasi pembayaran tersedia setelah pendaftaran jadwal disetujui oleh admin.'],
            ['Ketentuan Bukti Pembayaran', 'Unggah bukti pembayaran yang jelas dan sesuai dengan ketentuan pada halaman pembayaran.'],
            ['Informasi Layanan untuk Peserta', 'Periksa pengumuman secara berkala untuk mengetahui informasi pelayanan terbaru.'],
            ['Kehadiran sesuai Waktu Terpilih', 'Mohon hadir pada tanggal dan jam yang tertera pada jadwal pilihan Anda.'],
            ['Pengajuan Perubahan Jadwal', 'Periksa status pendaftaran dan informasi terbaru apabila terdapat penyesuaian jadwal.'],
            ['Pelayanan pada Hari Libur', 'Ketersediaan layanan pada hari libur mengikuti jadwal yang ditampilkan di aplikasi.'],
            ['Bantuan untuk Pendaftaran', 'Hubungi petugas melalui kanal informasi resmi apabila memerlukan bantuan pendaftaran.'],
        ];

        foreach ($legacyAnnouncementContent as $index => [$title, $content]) {
            $number = $index + 1;
            $legacyTitles = [
                \sprintf('Pengumuman uji pagination %02d', $number),
                \sprintf('Pengumuman Demo Pagination %02d', $number),
            ];

            Pengumuman::query()
                ->whereIn('judul', $legacyTitles)
                ->get()
                ->each(function (Pengumuman $announcement) use ($title, $content): void {
                    $announcement->update([
                        'judul' => $title,
                        'isi' => $content,
                    ]);
                });
        }

        $disk = Storage::disk('local');

        $legacyPayments = Pembayaran::query()
            ->where('bukti_pembayaran', 'like', 'pagination-demo/payment-proof-%')
            ->get();

        foreach ($legacyPayments as $payment) {
            $oldPath = $payment->getAttribute('bukti_pembayaran');

            if (
                ! \is_string($oldPath)
                || \preg_match('/payment-proof-(\d+)\.pdf$/', $oldPath, $matches) !== 1
            ) {
                continue;
            }

            $newPath = \sprintf(
                'bukti-pembayaran/contoh/bukti-lama-%02d.pdf',
                (int) $matches[1]
            );

            if ($disk->exists($oldPath)) {
                if (! $disk->move($oldPath, $newPath)) {
                    throw new RuntimeException('Unable to normalize a sample payment proof file.');
                }
            } elseif (! $disk->put($newPath, "%PDF-1.4\n% Bukti pembayaran simulasi.\n%%EOF\n")) {
                throw new RuntimeException('Unable to create a normalized sample payment proof file.');
            }

            $payment->update(['bukti_pembayaran' => $newPath]);
        }
    }

    private function schedule(string $date, string $startTime, string $endTime): JadwalVaksinasi
    {
        $schedule = JadwalVaksinasi::query()
            ->whereDate('tanggal', $date)
            ->whereTime('jam_mulai', $startTime)
            ->whereTime('jam_selesai', $endTime)
            ->first();

        if ($schedule !== null) {
            $schedule->update(['kuota' => 50]);

            return $schedule;
        }

        return JadwalVaksinasi::query()->create([
            'tanggal' => $date,
            'jam_mulai' => $startTime,
            'jam_selesai' => $endTime,
            'kuota' => 50,
        ]);
    }

    private function participant(string $email, string $name, string $status, int $nikSuffix): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('Demo12345!'),
                'role' => 'peserta',
                'status_akun' => $status,
                'alasan_penolakan' => null,
                'verified_by' => null,
                'verified_at' => null,
                'email_verified_at' => now(),
            ]
        );

        $user->profilPeserta()->updateOrCreate(
            [],
            [
                'nik' => '900000000000'.str_pad((string) $nikSuffix, 4, '0', STR_PAD_LEFT),
                'no_telepon' => '081200000000',
                'alamat' => 'Alamat contoh untuk data demonstrasi pagination.',
            ]
        );

        return $user;
    }
}
