<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Laporan - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="owner-page">
    <div class="owner-app" data-owner-reports-page>
        <aside class="owner-sidebar">
            <a class="owner-brand" href="{{ route('owner.dashboard') }}">LaundryTrack</a>
            <p class="owner-laundry-name" data-owner-reports-laundry-name>Memuat nama laundry...</p>
            <nav class="owner-nav" aria-label="Navigasi pemilik">
                <a href="{{ route('owner.dashboard') }}">Dashboard</a>
                <a href="{{ route('owner.dashboard') }}#orders">Pesanan</a>
                <a href="{{ route('owner.dashboard') }}#services">Layanan</a>
                <a href="{{ route('customers.page') }}">Pelanggan</a>
                <a href="{{ route('payments.page') }}">Pembayaran</a>
                <a class="is-current" href="{{ route('owner.reports') }}" aria-current="page">Laporan</a>
                <a href="{{ route('owner.users') }}">Pengguna</a>
            </nav>
            <div class="owner-profile">
                <strong data-owner-reports-name>Memuat akun...</strong>
                <span>Pemilik</span>
                <button class="owner-logout" type="button" data-owner-reports-logout>Keluar</button>
            </div>
        </aside>

        <main class="owner-main">
            <header class="owner-heading">
                <div>
                    <span class="owner-role">PEMILIK</span>
                    <h1>Laporan</h1>
                    <p>Ringkasan pesanan dan pembayaran berdasarkan periode.</p>
                </div>
                <button class="owner-refresh" type="button" data-owner-reports-refresh>Muat ulang</button>
            </header>

            <p class="owner-feedback" data-owner-reports-feedback role="alert" aria-live="polite" hidden></p>

            <section class="owner-panel owner-report-filter-panel" aria-labelledby="owner-report-filter-title">
                <div class="owner-panel-heading">
                    <div>
                        <h2 id="owner-report-filter-title">Periode laporan</h2>
                        <p>Pilih tanggal pembuatan pesanan yang ingin ditampilkan.</p>
                    </div>
                </div>
                <form class="service-form" data-owner-report-form>
                    <div class="owner-report-filter-grid">
                        <div class="order-form-field">
                            <label for="owner-report-start">Dari tanggal</label>
                            <input id="owner-report-start" name="start_date" type="date" required>
                        </div>
                        <div class="order-form-field">
                            <label for="owner-report-end">Sampai tanggal</label>
                            <input id="owner-report-end" name="end_date" type="date" required>
                        </div>
                        <button class="owner-button" type="submit">Tampilkan laporan</button>
                    </div>
                </form>
            </section>

            <section class="owner-stats owner-report-stats" aria-label="Ringkasan laporan">
                <article class="owner-stat">
                    <span>Jumlah pesanan</span>
                    <strong data-report-order-count>0</strong>
                    <small>Sesuai periode dipilih</small>
                </article>
                <article class="owner-stat">
                    <span>Nilai pesanan</span>
                    <strong data-report-order-total>Rp0</strong>
                    <small>Tidak termasuk pesanan dibatalkan</small>
                </article>
                <article class="owner-stat">
                    <span>Sudah dibayar</span>
                    <strong data-report-paid-total>Rp0</strong>
                    <small>Status pembayaran lunas</small>
                </article>
                <article class="owner-stat">
                    <span>Belum dibayar</span>
                    <strong data-report-unpaid-total>Rp0</strong>
                    <small>Pesanan belum dibatalkan</small>
                </article>
            </section>

            <section class="owner-panel owner-report-table-panel" aria-labelledby="owner-report-orders-title">
                <div class="owner-panel-heading">
                    <div>
                        <h2 id="owner-report-orders-title">Rincian pesanan</h2>
                        <p data-report-orders-count>Memuat laporan...</p>
                    </div>
                </div>
                <div class="owner-table-scroll">
                    <table class="owner-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kode</th>
                                <th>Pelanggan</th>
                                <th>Layanan</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody data-report-orders>
                            <tr><td class="owner-empty" colspan="7">Memuat laporan...</td></tr>
                        </tbody>
                    </table>
                </div>
                <nav class="orders-status-tabs orders-pagination" aria-label="Halaman laporan" data-report-pagination>
                    <button type="button" data-report-page-previous disabled>Sebelumnya</button>
                    <span data-report-page-label>Halaman 1</span>
                    <button type="button" data-report-page-next disabled>Berikutnya</button>
                </nav>
            </section>
        </main>
    </div>
</body>
</html>
