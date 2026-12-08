<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Dashboard Kasir - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="cashier-page">
    <div class="cashier-app" data-cashier-dashboard>
        <aside class="cashier-sidebar">
            <a class="cashier-brand" href="{{ route('dashboard') }}">LaundryTrack</a>
            <nav class="cashier-nav" aria-label="Navigasi kasir">
                <a class="is-current" href="#dashboard" aria-current="page" data-dashboard-view-link="dashboard">Dashboard</a>
                <a href="#orders" data-dashboard-view-link="orders">Pesanan</a>
                <a href="{{ route('customers.page') }}">Pelanggan</a>
                <a href="{{ route('payments.page') }}">Pembayaran</a>
            </nav>
            <div class="cashier-profile">
                <strong data-cashier-name>Memuat akun...</strong>
                <span>Kasir</span>
                <button class="cashier-logout" type="button" data-cashier-logout>Keluar</button>
            </div>
        </aside>

        <main class="cashier-main">
            <div id="dashboard" data-dashboard-content>
            <header class="cashier-heading">
                <div>
                    <span class="cashier-role">KASIR</span>
                    <h1>Dashboard Kasir</h1>
                    <p>Antrean kerja hari ini</p>
                </div>
                <a class="cashier-mobile-orders" href="#orders" data-dashboard-view-link="orders">Pesanan</a>
            </header>

            <section class="cashier-shortcuts" aria-label="Akses cepat">
                <a class="cashier-shortcut cashier-shortcut-primary" href="#order-form">
                    <strong>+ Pesanan baru</strong>
                    <span>Catat cucian pelanggan dan cetak nota</span>
                </a>
                <a class="cashier-shortcut" href="{{ route('payments.page') }}">
                    <strong>Catat pembayaran</strong>
                    <span>Catat pembayaran pesanan</span>
                </a>
                <a class="cashier-shortcut" href="{{ route('customers.page') }}">
                    <strong>Pelanggan</strong>
                    <span>Kelola data pelanggan</span>
                </a>
            </section>

            <p class="cashier-feedback" data-cashier-feedback role="status" aria-live="polite" hidden></p>

            <section class="cashier-stats" aria-label="Ringkasan antrean">
                <article class="cashier-stat">
                    <span>Menunggu dicuci</span>
                    <strong data-cashier-waiting>0</strong>
                </article>
                <article class="cashier-stat">
                    <span>Sedang diproses</span>
                    <strong data-cashier-processing>0</strong>
                </article>
                <article class="cashier-stat">
                    <span>Siap diambil</span>
                    <strong data-cashier-ready>0</strong>
                </article>
                <article class="cashier-stat cashier-stat-late">
                    <span>Terlambat</span>
                    <strong data-cashier-late>0</strong>
                </article>
                <article class="cashier-stat cashier-stat-picked">
                    <span>Sudah diambil</span>
                    <strong data-cashier-picked>0</strong>
                </article>
            </section>

            <section class="cashier-queue" aria-labelledby="cashier-queue-title">
                <div class="cashier-queue-heading">
                    <div>
                        <h2 id="cashier-queue-title">Antrean kerja</h2>
                        <p data-cashier-count>Memuat pesanan...</p>
                    </div>
                    <button class="cashier-refresh" type="button" data-cashier-refresh>Muat ulang</button>
                </div>
                <div class="cashier-table-scroll">
                    <table class="cashier-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pelanggan</th>
                                <th>Layanan</th>
                                <th>Status</th>
                                <th>Ketepatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-cashier-orders>
                            <tr><td class="cashier-empty" colspan="6">Memuat pesanan...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            </div>

            @include('orders._panel', ['embedded' => true])
        </main>

        @include('cashier._templates')
    </div>
</body>
</html>
