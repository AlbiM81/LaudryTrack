<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Autentikasi API

Jalankan migrasi untuk menambahkan kolom username/peran dan tabel token:

```bash
php artisan migrate
```

Untuk membuat akun pengembangan Pemilik dan Kasir, jalankan `php artisan db:seed`.
Seeder menggunakan username `pemilik` dan `kasir`, dengan password awal `password123`.
Jangan gunakan kredensial bawaan ini di production.

Endpoint tersedia di prefix `/api`:

- `POST /api/auth/login` dengan `username` dan `password` menghasilkan token Bearer.
- `GET /api/auth/me` mengembalikan user yang sedang login.
- `POST /api/auth/logout` mencabut token yang sedang digunakan.
- Rute terlindungi memakai header `Authorization: Bearer <token>`.
- Antarmuka web menggunakan session Laravel selain token API. Halaman operasional memeriksa autentikasi dan peran di server; halaman Pemilik menolak akses Kasir.
- Peran dikelola oleh Spatie Permission; Gate `access-owner`, `access-staff`, dan `manage-orders` memeriksa hak akses tanpa middleware role.
- Pengelolaan akun Kasir tersedia untuk Pemilik melalui `GET/POST /api/owner/cashiers`, `GET/PUT/PATCH/DELETE /api/owner/cashiers/{id}`. `DELETE` menonaktifkan akun dan mencabut seluruh token Kasir.
- Pesanan tersedia melalui `GET /api/orders` dan `GET /api/orders/{id}` untuk Pemilik/Kasir, serta `POST /api/orders`, `PUT/PATCH /api/orders/{id}`, dan `DELETE /api/orders/{id}` khusus Kasir. DELETE hanya membatalkan pesanan yang belum selesai agar riwayat tetap tersimpan. `order_code` dibuat otomatis dan unik; total selalu dihitung server dan tidak menerima nilai dari klien. Halaman untuk mengecek pesanan tersedia di `/orders` setelah login.
- Pesanan dengan katalog layanan dapat berisi satu atau lebih item melalui `items: [{ "service_id": 1, "quantity": 2 }]`. Harga tiap item diambil dari katalog, total dijumlahkan server, dan tanggal estimasi mengikuti layanan dengan estimasi terlama. Format lama `service_id`/`quantity` tetap diterima untuk kompatibilitas.
- Daftar pesanan, pembayaran, dan laporan menggunakan pagination server-side (25 item per halaman secara default, maksimal 100). Dashboard dan ringkasan pembayaran/laporan memakai agregat server agar angka total tetap mencakup seluruh data, bukan hanya halaman yang sedang ditampilkan.
- Endpoint ringkasan dashboard tersedia di `GET /api/orders/dashboard`, pembayaran di `GET /api/orders/payments`, dan laporan Pemilik di `GET /api/owner/reports?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD`. Daftar pesanan menerima parameter `page`, `per_page`, `status`, dan `search`.
- Status mengikuti alur `menunggu` → `diproses` → `selesai` → `diambil`; pesanan hanya dapat dibatalkan sebelum selesai. Setiap perubahan status disimpan sebagai riwayat.
- Kasir mencatat pembayaran lunas dengan `POST /api/orders/{id}/payment` dan metode `tunai`, `transfer`, atau `qris`. Status dapat diperbarui melalui `PATCH /api/orders/{id}/payment` dengan `status: "lunas"` (serta `method`) atau `status: "belum_dibayar"`. Nominal lunas sama dengan total pesanan.

Pendaftaran Pemilik tersedia di `/register`. Pemulihan kata sandi tersedia di `/forgot-password` dan dikirim melalui email. Untuk pengiriman email sungguhan, atur `MAIL_MAILER=smtp` beserta host, port, username, password, dan pengirim email di environment server. Mailer `log` hanya menulis tautan reset ke log aplikasi.

## Estimasi dan notifikasi WhatsApp

Estimasi siap diambil dihitung dari tanggal pesanan dibuat ditambah `estimated_days` pada layanan. Pesanan aktif yang melewati tanggal estimasi diberi peringatan terlambat; order lama yang tidak memiliki estimasi tidak dianggap terlambat. Form pesanan meminta nomor WhatsApp, tetapi notifikasi hanya dikirim jika pelanggan mencentang persetujuan WhatsApp.

Integrasi menggunakan WhatsApp Business Cloud API. Isi variabel berikut di environment server; jangan simpan access token di source code:

```dotenv
WHATSAPP_BASE_URL=https://graph.facebook.com
WHATSAPP_API_VERSION=v22.0
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_COMPLETED_TEMPLATE=
WHATSAPP_LATE_TEMPLATE=
WHATSAPP_TEMPLATE_LANGUAGE=id
```

Buat dan minta persetujuan Meta untuk dua template berbahasa yang sesuai. Template selesai memakai urutan parameter body: nama pelanggan, kode pesanan, layanan, nama laundry. Template terlambat memakai: nama pelanggan, kode pesanan, layanan, tanggal estimasi (`dd-mm-yyyy`). Isi `WHATSAPP_COMPLETED_TEMPLATE` dan `WHATSAPP_LATE_TEMPLATE` dengan nama template yang disetujui. Jika konfigurasi belum lengkap, notifikasi tetap menunggu dan tidak akan dikirim.

Jalankan migrasi, worker antrean, dan scheduler:

```bash
php artisan migrate
php artisan queue:work
php artisan schedule:work
```

Worker dan scheduler perlu berjalan terus-menerus. Di Windows/XAMPP, jalankan keduanya sebagai proses terpisah atau atur melalui Windows Task Scheduler. Di server yang menggunakan cron, jalankan `php artisan schedule:run` setiap menit. Pemeriksaan keterlambatan berjalan setiap 15 menit dan membuat paling banyak satu pengingat terlambat per pesanan.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
