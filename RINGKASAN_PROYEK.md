# Ringkasan Proyek LaundryTrack

## 1. Gambaran umum

LaundryTrack adalah aplikasi web dan API untuk membantu operasional usaha laundry. Sistem menangani layanan, pelanggan, pesanan, pembayaran, hak akses Pemilik dan Kasir, serta pelacakan pesanan dan notifikasi WhatsApp.

**Tujuan proyek:** mengurangi pencatatan manual, menjaga data tiap usaha tetap terpisah, dan memberi Pemilik maupun Kasir akses sesuai tugasnya.

## 2. Ruang lingkup dan fitur

- **Akun dan autentikasi:** pendaftaran Pemilik, login web berbasis session, token API, reset kata sandi, dan pengelolaan akun Kasir.
- **Hak akses:** peran Pemilik dan Kasir; halaman operasional serta halaman Pemilik diperiksa di server.
- **Layanan:** Pemilik mengelola katalog layanan, harga, satuan, dan estimasi waktu.
- **Pelanggan:** Kasir mengelola data pelanggan; data pelanggan juga diselaraskan saat pesanan dibuat atau diperbarui.
- **Pesanan:** satu atau lebih item layanan, kode unik, total server-side, estimasi dari item dengan durasi terlama, alur status tervalidasi beserta riwayat, dan pelacakan publik.
- **Pembayaran:** status lunas/belum dibayar yang dapat diperbarui, dengan nominal lunas mengikuti total pesanan dan metode tunai, transfer, atau QRIS.
- **Laporan dan keterlambatan:** halaman laporan serta penandaan pesanan yang melewati estimasi.
- **Performa daftar:** pesanan, pembayaran, dan laporan dimuat per halaman di server; dashboard dan ringkasan menggunakan agregat server sehingga tidak perlu memuat semua pesanan ke browser.
- **Notifikasi WhatsApp:** notifikasi selesai dan terlambat dikirim melalui WhatsApp Cloud API dengan antrean. Pengiriman mensyaratkan persetujuan pelanggan.
- **Antarmuka web:** halaman login, dashboard, layanan, pelanggan, pesanan, pembayaran, laporan, dan pengelolaan pengguna.

## 3. Teknologi

- PHP 8.2 dan Laravel 12.
- Laravel Sanctum untuk token API.
- Spatie Laravel Permission untuk peran dan izin.
- Eloquent ORM serta migration dan seeder untuk pengelolaan skema dan data awal.
- Blade untuk halaman web; Vite untuk proses aset front-end.
- PHPUnit 11 untuk pengujian.
- WhatsApp Business Cloud API untuk integrasi notifikasi.

## 4. Metode pengembangan dan manajemen proyek

Riwayat branch dan merge menunjukkan pengembangan dilakukan **secara bertahap dan inkremental**: fitur dibangun per bagian, kemudian digabungkan. Urutan yang tampak dalam riwayat mencakup autentikasi dan RBAC, CRUD pelanggan/pesanan, dashboard, halaman pesanan, pelacakan, layanan, peringatan terlambat, pembayaran, dan laporan.

Branch menggunakan nama yang mengindikasikan tujuan perubahan, misalnya `feat/halaman-pelanggan`, `feat/peringatan-terlambat`, dan `fix/bug`. Riwayat mencatat penggabungan melalui Pull Request, termasuk PR #9 untuk autentikasi/RBAC, PR #28 untuk pelacakan pesanan, PR #33 untuk peringatan terlambat, PR #36 untuk halaman pembayaran, dan PR #37 untuk halaman laporan.

**Interpretasi untuk materi kuliah:** pola tersebut sejalan dengan pengembangan iteratif/incremental dan alur kerja berbasis fitur. Namun, repositori tidak membuktikan bahwa tim menjalankan Scrum atau Kanban secara formal: artefak seperti sprint, product backlog, estimasi, board, dan retrospektif tidak ditemukan dalam bukti yang ditinjau. Demikian pula, adanya merge Pull Request membuktikan penggunaan PR, tetapi tidak cukup untuk menyimpulkan bahwa setiap PR memiliki persetujuan reviewer atau pemeriksaan CI.

### Siklus kerja yang tercermin

1. Memilih satu kebutuhan atau fitur.
2. Mengembangkan perubahan pada branch fitur atau perbaikan.
3. Mencatat perubahan dengan commit.
4. Mengajukan dan menggabungkan Pull Request.
5. Menguji perilaku fitur melalui test.

Ini adalah rekonstruksi dari struktur branch dan riwayat Git, bukan klaim bahwa setiap perubahan mengikuti prosedur tertulis yang sama.

## 5. Arsitektur dan Design Pattern

Struktur aplikasi mengikuti pola **MVC (Model–View–Controller)** Laravel:

- **Model** merepresentasikan data dan relasi, misalnya `Order`, `Customer`, `Service`, dan `User`.
- **View** berupa halaman Blade di `resources/views`.
- **Controller** menerima request, menjalankan validasi dan alur aplikasi, lalu mengembalikan respons API atau halaman.

Beberapa pola dan prinsip desain yang terlihat:

- **Repository Pattern, digunakan secara selektif:** `UserRepository` memusatkan pencarian akun berdasarkan username dan dipakai oleh `AuthService`. Pola ini tidak diterapkan ke semua model.
- **Service Layer:** `AuthService` memisahkan proses autentikasi; `OrderNotificationService` mengatur antrean notifikasi; `WhatsAppCloudApi` menangani komunikasi dengan penyedia eksternal.
- **Dependency Injection:** service diberikan kepada controller atau command melalui container Laravel, sehingga dependensi tidak perlu dibuat langsung di dalam alur pemanggil.
- **Active Record / ORM:** model Eloquent menangani operasi basis data dan relasi.
- **Job Queue:** `SendOrderWhatsAppNotification` menjalankan pengiriman di worker, dengan percobaan ulang dan pencatatan kegagalan.
- **Scheduled Command:** command pemeriksaan pesanan terlambat dijadwalkan setiap 15 menit dan mencegah proses tumpang tindih.
- **RBAC dan middleware authorization:** middleware/Gate membatasi endpoint berdasarkan peran dan kemampuan pengguna.
- **Transaksi basis data:** transaksi digunakan untuk menjaga operasi yang saling terkait tetap konsisten, termasuk perubahan pesanan, akun Kasir, dan pembayaran.
- **Riwayat audit:** perubahan status pesanan mencatat status asal, tujuan, pengguna, dan waktu perubahan.

Pemisahan data usaha juga diterapkan menggunakan `owner_id`: query dan pemeriksaan kepemilikan mencegah Pemilik/Kasir melihat atau mengubah data laundry lain.

## 6. Pengelolaan data dan aturan bisnis

- Total pesanan dihitung server dari kuantitas dan harga satuan; klien tidak menentukan nilai total.
- daftar pesanan, pembayaran, dan laporan menggunakan pagination server-side; agregat ringkasan dihitung di server dan tidak terbatas pada halaman yang sedang ditampilkan.
- Kode pesanan dibuat otomatis dan unik.
- Layanan yang dipilih harus dimiliki oleh laundry yang sedang aktif.
- Estimasi satu pesanan mengikuti item layanan dengan jumlah hari terlama; harga dan subtotal item disimpan sebagai snapshot.
- Status mengikuti `menunggu → diproses → selesai → diambil`; pembatalan hanya diizinkan sebelum pesanan selesai dan tidak menghapus riwayat.
- Pesanan selesai, diambil, atau dibatalkan tidak ditandai sebagai pesanan yang sedang terlambat.
- Pembayaran dapat diubah menjadi lunas atau belum dibayar; nominal lunas sama dengan total pesanan.
- Setelah pesanan lunas, totalnya tidak dapat diubah.
- Tanggal estimasi dan keterlambatan dihitung menggunakan zona waktu Asia/Jakarta.
- Notifikasi pelanggan hanya diproses bila nomor WhatsApp dan persetujuan pelanggan tersedia.
- Data publik untuk pelacakan pesanan dibatasi pada informasi status dan estimasi yang diperlukan.

## 7. Pengujian dan kualitas

Pengujian mencakup autentikasi, izin Pemilik/Kasir, isolasi data antar-laundry, CRUD layanan dan pelanggan, alur pesanan, validasi total dan tanggal estimasi, pembayaran, migrasi tenancy, serta kondisi pengiriman notifikasi.

**Hasil pemeriksaan terakhir:** `php artisan test` — **62 test lulus, 455 assertion**; `npm run build`, Laravel Pint, dan pemeriksaan `git diff --check` juga berhasil. Ini menunjukkan suite pengujian yang ada berhasil pada kondisi saat pemeriksaan, bukan jaminan bahwa seluruh kondisi produksi atau integrasi eksternal telah diuji.

Contoh prinsip kualitas yang diuji:

- akses ditolak untuk peran yang tidak berwenang;
- data usaha tidak bocor antar-Pemilik;
- masukan yang tidak valid ditolak;
- pembayaran ganda dan perubahan total pesanan lunas dicegah;
- satu pengingat keterlambatan dibuat per pesanan;
- transisi status, riwayat, estimasi multi-item, pembayaran lunas/belum lunas, dan proteksi halaman Pemilik;
- notifikasi tidak dikirim tanpa persetujuan pelanggan.

## 8. Hubungan dengan materi kuliah

| Materi | Penerapan pada LaundryTrack |
|---|---|
| Software Development Life Cycle | Pengembangan fitur bertahap dari kebutuhan autentikasi hingga laporan dan pembayaran. |
| Metode pengembangan | Iteratif/incremental berdasarkan perubahan branch dan merge; bukan bukti Scrum formal. |
| Project management | Pekerjaan dipisah menurut fitur/perbaikan dan diintegrasikan melalui Pull Request. |
| Version control | Git branch, commit, dan riwayat merge menjaga jejak perubahan. |
| Pull Request | Digunakan sebagai jalur penggabungan pekerjaan, contohnya rangkaian PR fitur yang tercatat di riwayat. |
| Arsitektur perangkat lunak | MVC Laravel dengan API, halaman Blade, service, job, dan command terjadwal. |
| Design pattern | MVC, Repository (selektif), Service Layer, Dependency Injection, ORM/Active Record, dan Queue Job. |
| Database | Relasi model, migration, transaksi, pembatasan kepemilikan data, serta snapshot harga layanan pada pesanan. |
| Keamanan aplikasi | Session web dan token API, authorization berbasis peran di server, validasi, rate limit endpoint tertentu, isolasi data, serta secret konfigurasi melalui environment. |
| Software testing | Feature test dan unit test dengan PHPUnit; hasil pemeriksaan terbaru tercatat di atas. |
| Integrasi sistem | WhatsApp Cloud API dengan antrean, retry, status pengiriman, dan persetujuan pelanggan. |

## 9. Catatan pengembangan lanjutan

Untuk memperkuat praktik rekayasa perangkat lunak, proyek dapat menambahkan dokumentasi kebutuhan dan kriteria penerimaan, template PR dan checklist review, pipeline CI untuk test otomatis, serta dokumentasi keputusan arsitektur. Pengujian integrasi WhatsApp di lingkungan non-produksi dan pemantauan worker/scheduler juga penting sebelum penggunaan operasional.

## 10. Kesimpulan

LaundryTrack merupakan aplikasi operasional laundry dengan pembagian hak akses, pemisahan data per usaha, pesanan multi-item, status dan riwayat tervalidasi, pembayaran yang dapat diperbarui, serta integrasi notifikasi. Dari sudut pandang materi kuliah, proyek ini memperlihatkan pengembangan inkremental, version control berbasis branch dan Pull Request, arsitektur MVC, sejumlah design pattern, transaksi basis data, pengujian otomatis, dan integrasi asynchronous. Klaim proses dibatasi pada hal-hal yang dapat dibuktikan dari kode dan riwayat repositori.

### Berkas rujukan di repositori

- API dan middleware rute: `routes/api.php`
- Controller pesanan: `app/Http/Controllers/OrderController.php`
- Service autentikasi dan notifikasi: `app/Services/AuthService.php`, `app/Services/OrderNotificationService.php`
- Job notifikasi WhatsApp: `app/Jobs/SendOrderWhatsAppNotification.php`
- Command dan scheduler: `app/Console/Commands/ProcessOrderReminders.php`, `routes/console.php`
- Pengujian: `tests/Feature/` dan `tests/Unit/`
