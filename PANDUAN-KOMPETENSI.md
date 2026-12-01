# Panduan Penjelasan Kompetensi Kerja - VaksinSehat

Dokumen ini berisi bahan penjelasan komponen pemrograman dan 18 kompetensi kerja yang dikaitkan dengan aplikasi VaksinSehat. Teks di bawah dapat digunakan untuk laporan atau presentasi. Sesuaikan kata "saya" dengan pembagian kerja tim dan siapkan bukti yang disebutkan.

> **Catatan:** Bedakan fitur yang memang sudah tersedia di kode dengan kegiatan yang masih perlu dilakukan di lingkungan uji atau produksi. Jangan menyatakan kegiatan selesai sebelum ada bukti pelaksanaannya.

## 1. Komponen dalam pemrograman

Alur sederhananya adalah: **pengguna membuka halaman -> route menentukan tujuan -> middleware memeriksa izin -> controller menjalankan proses -> model membaca atau menyimpan data -> database menyimpan data -> view menampilkan hasilnya.**

| Komponen | Kegunaan sederhana | Contoh dalam aplikasi |
| --- | --- | --- |
| **Route (rute)** | Menentukan URL dan proses yang menangani permintaan tersebut. | `routes/web.php` menghubungkan URL jadwal ke controller jadwal. |
| **Middleware** | Memeriksa izin sebelum pengguna masuk ke proses atau halaman. | Middleware peran membatasi halaman admin; middleware status akun membatasi fitur peserta yang belum disetujui. |
| **Controller** | Mengatur alur permintaan: menerima input, memvalidasi, memanggil model, lalu menampilkan halaman atau mengarahkan pengguna. | `PendaftaranVaksinasiController` menangani daftar jadwal dan permintaan peserta untuk mendaftar. |
| **Model** | Mewakili data dan hubungan antardata agar aplikasi dapat membaca atau menyimpannya. | `User`, `JadwalVaksinasi`, dan `PendaftaranVaksinasi`. |
| **Migration** | Menjadi cetak biru struktur database: tabel, kolom, dan indeks. | Migration membangun tabel akun, jadwal, pendaftaran, pembayaran, dan tabel terkait. |
| **Database** | Menyimpan data aplikasi yang sebenarnya. | Akun, jadwal vaksinasi, pendaftaran, pembayaran, dan pengumuman. |
| **Seeder** | Mengisi data awal untuk menyiapkan aplikasi. | Akun admin pengembangan, jadwal contoh, atau berita edukasi. |
| **Factory** | Membuat data contoh secara cepat, terutama untuk pengujian. | Membuat beberapa akun peserta uji tanpa mengisi data satu per satu. |
| **View** | Membentuk halaman yang dilihat pengguna. | Template Blade di `resources/views/` menampilkan tabel, formulir, pesan validasi, dan tombol. |
| **CSS dan JavaScript** | CSS mengatur tampilan; JavaScript menambahkan interaksi di browser. | CSS membuat halaman responsif; JavaScript mengatur interaksi carousel. Keduanya tidak menggantikan validasi server. |
| **Config dan `.env`** | Menyimpan pengaturan aplikasi dan nilai khusus lingkungan. | Koneksi database, biaya vaksinasi, dan API key. File `.env` dan rahasianya tidak boleh dibagikan atau dimasukkan ke Git. |
| **Artisan command dan scheduler** | Menjalankan tugas aplikasi secara manual atau terjadwal. | Membuat jadwal harian, mengambil berita, dan memeriksa pendaftaran yang kedaluwarsa. |
| **Storage** | Menyimpan file yang dihasilkan atau diunggah aplikasi. | Bukti pembayaran disimpan secara privat. |
| **Test/pengujian** | Memastikan alur, aturan, dan pembatasan akses bekerja sesuai harapan. | Pest menguji registrasi, kuota, pembayaran, dan akses admin/peserta. |

### Contoh alur peserta memilih jadwal

1. Peserta membuka halaman jadwal. **Route** mencocokkan URL dengan proses yang sesuai.
2. **Middleware** memeriksa bahwa pengguna sudah login, berperan sebagai peserta, dan akunnya telah disetujui.
3. **Controller** menampilkan jadwal. Saat formulir dikirim, controller memvalidasi input serta memeriksa kuota dan pendaftaran ganda.
4. **Model** membaca jadwal dan menyimpan pendaftaran ke **database**. Bentuk tabelnya ditentukan oleh **migration**.
5. Controller mengembalikan **view** berisi hasil atau pesan yang akan ditampilkan di browser.
6. **Test** mengirim permintaan contoh dan memeriksa bahwa hasilnya benar, termasuk kasus yang harus ditolak.

Dengan demikian, migration menjelaskan **bentuk penyimpanan**, model membantu program **menggunakan data**, controller mengatur **proses**, route menentukan **permintaan masuk ke mana**, middleware memeriksa **siapa yang boleh mengakses**, dan view menentukan **apa yang dilihat pengguna**.

## 2. Penjelasan kompetensi kerja

### 2.1 Melaksanakan cutover aplikasi

**Teks penjelasan:** "Cutover adalah pemindahan aplikasi dari lingkungan pengembangan atau pengujian ke lingkungan operasional. Sebelum cutover, saya menyiapkan konfigurasi produksi, backup database dan berkas, aset hasil build, migrasi database, scheduler, pemeriksaan fungsi, dan rencana pemulihan jika terjadi masalah."

**Yang perlu dilakukan atau ditunjukkan:** Bukti backup, konfigurasi tanpa membocorkan rahasia, hasil build dan migrasi, pengaturan scheduler, checklist setelah rilis, persetujuan, serta rencana rollback. Cutover baru dapat disebut selesai setelah benar-benar dilakukan dan diverifikasi pada server tujuan.

### 2.2 J.620100.045.01 - Memantau resource aplikasi

**Teks penjelasan:** "Pemantauan resource membantu mengetahui apakah aplikasi menggunakan CPU, memori, penyimpanan, koneksi database, atau waktu respons secara berlebihan. Saya memeriksa metrik server dan database agar gangguan dapat diketahui sebelum menghambat pendaftaran atau pembayaran."

**Yang perlu dilakukan atau ditunjukkan:** Ambil metrik dari hosting/server dan database, tentukan ambang batas, lalu catat hasil normal dan saat pengujian. Ukur pertumbuhan database dan penyimpanan bukti pembayaran. Proyek ini belum menunjukkan dashboard pemantauan resource, jadi buktinya perlu diambil dari lingkungan tempat aplikasi berjalan.

### 2.3 J.620100.025.02 - Melakukan debugging

**Teks penjelasan:** "Debugging adalah proses mencari penyebab kesalahan, memperbaikinya, lalu memastikan masalah tidak terulang. Saya mencoba mereproduksi masalah, memeriksa log dan alur route-controller-model, memperbaiki penyebabnya, kemudian menjalankan test terkait."

**Yang perlu dilakukan atau ditunjukkan:** Langkah reproduksi, log yang sudah disamarkan, penyebab masalah, perubahan yang dilakukan, dan hasil test. Jangan mencatat kata sandi, API key, data pribadi, atau bukti pembayaran ke log.

### 2.4 J.620100.038.01 - Melaksanakan pengujian oleh pengguna (UAT)

**Teks penjelasan:** "UAT dilakukan oleh calon pengguna atau perwakilannya untuk memastikan aplikasi sesuai kebutuhan kerja nyata. Saya meminta peserta dan admin mencoba alur registrasi, verifikasi akun, pemilihan jadwal, pembayaran, dan membaca pengumuman."

**Yang perlu dilakukan atau ditunjukkan:** Skenario berhasil dan gagal, hasil yang diharapkan dan aktual, catatan masalah, serta persetujuan pengguna. Pengujian otomatis Pest membantu menguji aplikasi, tetapi tidak menggantikan UAT oleh pengguna.

### 2.5 J.620100.020.02 - Menggunakan SQL

**Teks penjelasan:** "SQL digunakan untuk membuat struktur, membaca, menambah, dan memperbarui data dalam database. Di aplikasi ini, struktur tabel dikelola melalui migration, sedangkan Laravel menggunakan model dan query database untuk membaca jadwal, menghitung pendaftaran aktif, dan menyimpan keputusan admin."

**Yang perlu dilakukan atau ditunjukkan:** Tunjukkan tabel seperti `users`, `jadwal_vaksinasi`, dan `pendaftaran_vaksinasi`, serta contoh query lewat Eloquent atau SQL pada database uji. Migration menyediakan indeks unik email dan NIK. Sebelum menjalankan perubahan data penting, pastikan database yang digunakan benar dan siapkan backup.

### 2.6 J.620100.044.01 - Menerapkan alert notification jika aplikasi bermasalah

**Teks penjelasan:** "Alert notification memberi tahu petugas ketika terjadi kondisi yang perlu ditangani, misalnya error berulang, disk hampir penuh, atau database tidak dapat diakses. Alert perlu memiliki kondisi pemicu, penerima, dan langkah tindak lanjut."

**Yang perlu dilakukan atau ditunjukkan:** Tentukan ambang batas dan saluran notifikasi, misalnya email atau layanan pemantauan, lalu uji apakah alert diterima. Repository ini belum menunjukkan integrasi alert operasional, jadi jangan menyatakan fitur ini aktif sebelum dikonfigurasi dan diuji di server.

### 2.7 J.620100.003.01 - Mengidentifikasi library, komponen, atau framework

**Teks penjelasan:** "Sebelum memilih library, saya mengidentifikasi kebutuhan aplikasi dan menilai kecocokan versi, keamanan, dukungan, lisensi, serta biaya pemeliharaan. Proyek ini menggunakan Laravel dan PHP untuk backend, Pest untuk pengujian, serta Vite dan Tailwind CSS untuk aset antarmuka."

**Yang perlu dilakukan atau ditunjukkan:** Tunjukkan `composer.json`, `package.json`, dan lockfile serta jelaskan kegunaan dependensi. Gemini digunakan secara opsional untuk pencarian berita. Sebelum menambah paket, periksa apakah kemampuan yang diperlukan sudah tersedia di Laravel atau paket yang terpasang.

### 2.8 J.620100.039.02 - Memberikan petunjuk teknis kepada pelanggan

**Teks penjelasan:** "Petunjuk teknis membantu pengguna memasang, mengonfigurasi, dan menggunakan aplikasi dengan aman. Saya menjelaskan persyaratan, instalasi, pengaturan database, cara menjalankan aplikasi, dan langkah penggunaan bagi peserta serta admin."

**Yang perlu dilakukan atau ditunjukkan:** Berikan panduan untuk registrasi peserta, persetujuan akun, pemilihan jadwal, pembayaran, dan pengumuman. Sertakan solusi masalah umum dan cara meminta bantuan. Jangan membagikan `.env`, kata sandi, atau API key.

### 2.9 J.620100.030.02 - Menerapkan pemrograman multimedia

**Teks penjelasan:** "Pemrograman multimedia menggabungkan media dan interaksi dalam antarmuka. Contohnya di aplikasi ini adalah carousel berita kesehatan dan gambar pendukung yang informatif serta responsif."

**Yang perlu dilakukan atau ditunjukkan:** Tunjukkan carousel atau gambar, lalu uji pada berbagai ukuran layar. Gunakan media yang boleh digunakan, optimalkan ukuran file, dan tambahkan teks alternatif. Aplikasi berfokus pada gambar dan carousel; jangan mengklaim memiliki audio atau video jika belum dibuat.

### 2.10 M.702090.001.01 - Mengelola proyek secara terintegrasi

**Teks penjelasan:** "Manajemen integrasi menyatukan ruang lingkup, jadwal, kualitas, risiko, perubahan, dan komunikasi dalam satu rencana kerja. Saya memastikan perubahan pada backend, database, antarmuka, dan pengujian saling sesuai serta memiliki penanggung jawab."

**Yang perlu dilakukan atau ditunjukkan:** Siapkan milestone, pembagian tugas, daftar risiko, catatan keputusan, dan status fitur. Tunjukkan bagaimana perubahan diperiksa dan diuji sebelum dimasukkan ke rilis.

### 2.11 J.620100.001.01 - Menganalisis tools

**Teks penjelasan:** "Saya memilih tools berdasarkan pekerjaan, kompatibilitas, dukungan, keamanan, dan biaya. Composer mengelola paket PHP, npm mengelola paket frontend, Artisan menjalankan tugas Laravel, Pest menguji aplikasi, dan Vite membangun aset frontend."

**Yang perlu dilakukan atau ditunjukkan:** Tunjukkan perintah yang digunakan, hasil build dan test, lockfile, serta alasan pemilihan tools. Hindari menambah tools yang fungsinya sudah dipenuhi oleh perangkat yang ada.

### 2.12 J.620100.002.01 - Menganalisis skalabilitas perangkat lunak

**Teks penjelasan:** "Skalabilitas adalah kemampuan aplikasi tetap berfungsi ketika jumlah pengguna, data, dan permintaan bertambah. Aplikasi ini sudah menggunakan pagination, indeks unik, transaksi, dan penguncian baris untuk membantu menjaga pengelolaan data."

**Yang perlu dilakukan atau ditunjukkan:** Uji beban yang mewakili perkiraan pengguna, lalu ukur waktu respons, CPU, memori, database, dan penyimpanan. Pagination dan transaksi membantu, tetapi tidak membuktikan aplikasi siap menanggung beban besar tanpa pengujian.

### 2.13 J.620100.043.01 - Menganalisis dampak perubahan terhadap aplikasi

**Teks penjelasan:** "Sebelum mengubah fitur, saya menilai bagian yang terdampak, ketergantungan data, keamanan, dan pengalaman pengguna. Contohnya, perubahan status pendaftaran dapat memengaruhi kuota jadwal, pembayaran, dashboard admin, dan riwayat peserta."

**Yang perlu dilakukan atau ditunjukkan:** Catat route, file, dan tabel yang terdampak; risiko; kebutuhan migration dan backup; test regresi; serta cara rollback. Setelah perubahan, jalankan test dan build yang relevan.

### 2.14 J.620100.029.02 - Menerapkan pemrograman paralel

**Teks penjelasan:** "Pemrograman paralel menjalankan beberapa pekerjaan pada waktu yang sama. Pada proses pendaftaran, beberapa request bersamaan tidak boleh menggunakan kuota yang sama atau membuat data ganda."

**Yang perlu dilakukan atau ditunjukkan:** Aplikasi menggunakan transaksi dan `lockForUpdate` pada beberapa proses untuk mengendalikan request bersamaan. Ini adalah pengendalian konkurensi database, bukan bukti penggunaan worker paralel. Lakukan pengujian request bersamaan dan periksa konsistensi kuota serta data.

### 2.15 M.702090.005.01 - Mengelola kualitas proyek

**Teks penjelasan:** "Manajemen kualitas memastikan aplikasi memenuhi kebutuhan dan standar yang disepakati. Saya menetapkan kriteria penerimaan, menjalankan test otomatis, memeriksa format kode, memperbaiki bug, dan menguji alur pengguna sebelum rilis."

**Yang perlu dilakukan atau ditunjukkan:** Simpan hasil test Pest, Laravel Pint, `npm run build`, catatan bug, perbaikan, dan hasil UAT. Pada pengujian terakhir, suite Pest melaporkan 80 test lulus dan 402 assertions; jalankan kembali pengujian setelah perubahan berikutnya.

### 2.16 J.620100.022.02 - Mengimplementasikan algoritma pemrograman

**Teks penjelasan:** "Algoritma adalah urutan langkah untuk menyelesaikan masalah. Contohnya, sistem menghitung sisa kuota berdasarkan pendaftaran aktif, menolak jadwal penuh atau pendaftaran ganda, dan mengakhiri pendaftaran yang melewati tenggat."

**Yang perlu dilakukan atau ditunjukkan:** Jelaskan input, aturan, hasil, dan kasus batas. Uji kuota penuh, tanggal yang sudah lewat, pendaftaran yang ditolak, dan unggah ulang setelah tenggat; tunjukkan hasilnya sesuai dengan data database.

### 2.17 J.620100.028.02 - Menerapkan pemrograman real-time

**Teks penjelasan:** "Sebagian proses aplikasi dijalankan secara berkala, seperti pembuatan jadwal harian dan pemeriksaan pendaftaran yang kedaluwarsa. Beberapa pemeriksaan juga dilakukan ketika halaman terkait diakses."

**Yang perlu dilakukan atau ditunjukkan:** Pastikan scheduler Laravel aktif pada server dan uji hasil serta waktu pelaksanaannya. Jelaskan batasannya: aplikasi belum menunjukkan pembaruan langsung melalui WebSocket atau push notification, sehingga perubahan mungkin baru terlihat setelah halaman dimuat ulang.

### 2.18 M.702090.002.01 - Mengelola ruang lingkup proyek

**Teks penjelasan:** "Manajemen ruang lingkup menentukan pekerjaan yang termasuk dan tidak termasuk dalam proyek. Ruang lingkup aplikasi ini mencakup akun dan verifikasi, jadwal dan pendaftaran, pembayaran, pengumuman, serta pengujian."

**Yang perlu dilakukan atau ditunjukkan:** Siapkan daftar kebutuhan, fitur selesai dan belum selesai, kriteria penerimaan, serta permintaan perubahan. Nyatakan dengan jelas hal yang belum dilakukan, seperti cutover produksi, alert operasional, UAT formal, atau pembaruan real-time langsung.

## 3. Catatan untuk presentasi

- Gunakan bagian komponen untuk menjelaskan bagaimana aplikasi dibangun.
- Pilih teks kompetensi yang sesuai dengan pekerjaan dan bukti yang benar-benar dimiliki.
- Untuk cutover, pemantauan resource, alert, UAT, dan uji beban, siapkan bukti pelaksanaan nyata; jangan hanya menunjukkan kode.
- Untuk demo, gunakan akun dan data uji. Jangan tampilkan kata sandi, API key, atau informasi pribadi.
