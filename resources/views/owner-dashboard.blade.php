<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Dashboard Pemilik - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="owner-page">
    <div class="owner-app" data-owner-dashboard>
        <aside class="owner-sidebar">
            <a class="owner-brand" href="{{ route('owner.dashboard') }}">LaundryTrack</a>
            <p class="owner-laundry-name" data-owner-laundry-name>Memuat nama laundry...</p>
            <nav class="owner-nav" aria-label="Navigasi pemilik">
                <a class="is-current" href="#dashboard" aria-current="page" data-dashboard-view-link="dashboard">Dashboard</a>
                <a href="#orders" data-dashboard-view-link="orders">Pesanan</a>
                <a href="#services" data-dashboard-view-link="services">Layanan</a>
                <a href="{{ route('customers.page') }}">Pelanggan</a>
                <a href="{{ route('payments.page') }}">Pembayaran</a>
                <a href="{{ route('owner.reports') }}">Laporan</a>
                <a href="{{ route('owner.users') }}">Pengguna</a>
            </nav>
            <div class="owner-profile">
                <strong data-owner-name>Memuat akun...</strong>
                <span>Pemilik</span>
                <button class="owner-logout" type="button" data-owner-logout>Keluar</button>
            </div>
        </aside>

        <main class="owner-main">
            <div id="dashboard" data-dashboard-content>
            <header class="owner-heading">
                <div>
                    <span class="owner-role">PEMILIK</span>
                    <h1>Dashboard Pemilik</h1>
                    <p>Pantau pesanan dan kelola usaha</p>
                </div>
                <div class="owner-heading-actions">
                    <a class="owner-button" href="#services" data-dashboard-view-link="services">Kelola layanan</a>
                    <a class="owner-button" href="{{ route('owner.users') }}">Kelola pengguna</a>
                </div>
            </header>

            <p class="owner-feedback" data-owner-feedback role="alert" aria-live="polite" hidden></p>

            <section class="owner-alert" data-owner-alert aria-live="polite" hidden>
                <p data-owner-alert-text></p>
                <a href="#owner-orders">Lihat pesanan</a>
            </section>

            <section class="owner-stats" aria-label="Ringkasan usaha">
                <article class="owner-stat owner-stat-attention">
                    <span>Perlu perhatian</span>
                    <strong data-owner-attention>0</strong>
                    <small>Menunggu atau diproses</small>
                </article>
                <article class="owner-stat owner-stat-late">
                    <span>Terlambat</span>
                    <strong data-owner-late>0</strong>
                    <small>Melewati tanggal estimasi</small>
                </article>
                <article class="owner-stat">
                    <span>Pesanan aktif</span>
                    <strong data-owner-active>0</strong>
                    <small>Belum diambil</small>
                </article>
                <article class="owner-stat">
                    <span>Pesanan 7 hari</span>
                    <strong data-owner-week>0</strong>
                    <small>Dibuat dalam 7 hari terakhir</small>
                </article>
                <article class="owner-stat">
                    <span>Nilai pesanan aktif</span>
                    <strong data-owner-value>Rp0</strong>
                    <small>Bukan status pelunasan</small>
                </article>
            </section>

            <div class="owner-content-grid">
                <section class="owner-panel owner-orders-panel" id="owner-orders" aria-labelledby="owner-orders-title">
                    <div class="owner-panel-heading">
                        <div>
                            <h2 id="owner-orders-title">Pesanan perlu perhatian</h2>
                            <p data-owner-orders-count>Memuat pesanan...</p>
                        </div>
                        <button class="owner-refresh" type="button" data-owner-refresh>Muat ulang</button>
                    </div>
                    <div class="owner-table-scroll">
                        <table class="owner-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Pelanggan</th>
                                    <th>Status</th>
                                    <th>Layanan</th>
                                    <th>Estimasi</th>
                                    <th>Ketepatan</th>
                                </tr>
                            </thead>
                            <tbody data-owner-orders>
                                <tr><td class="owner-empty" colspan="6">Memuat pesanan...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="owner-panel owner-chart-panel" aria-labelledby="owner-chart-title">
                    <h2 id="owner-chart-title">Pesanan 7 hari terakhir</h2>
                    <div class="owner-chart" data-owner-chart aria-label="Grafik jumlah pesanan per hari"></div>
                    <p class="owner-chart-caption">Jumlah pesanan berdasarkan tanggal dibuat</p>
                </section>
            </div>

            </div>

            @include('orders._panel', ['embedded' => true])
            @include('services._panel')
        </main>

        @include('owner-dashboard._templates')
    </div>
</body>
</html>
