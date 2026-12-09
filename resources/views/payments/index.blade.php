<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Pembayaran - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="cashier-page">
    <div class="cashier-app" data-payments-page>
        <aside class="cashier-sidebar">
            <a class="cashier-brand" href="/dashboard" data-payments-dashboard-link>LaundryTrack</a>
            <nav class="cashier-nav" aria-label="Navigasi kasir" data-payments-cashier-nav>
                <a href="/dashboard" data-payments-dashboard-link>Dashboard</a>
                <a href="/dashboard#orders">Pesanan</a>
                <a href="{{ route('customers.page') }}">Pelanggan</a>
                <a class="is-current" href="{{ route('payments.page') }}" aria-current="page">Pembayaran</a>
            </nav>
            <nav class="owner-nav" aria-label="Navigasi pemilik" data-payments-owner-nav hidden>
                <a href="/owner-dashboard" data-payments-dashboard-link>Dashboard</a>
                <a href="/owner-dashboard#orders">Pesanan</a>
                <a href="/owner-dashboard#services">Layanan</a>
                <a href="{{ route('customers.page') }}">Pelanggan</a>
                <a class="is-current" href="{{ route('payments.page') }}" aria-current="page">Pembayaran</a>
                <a href="{{ route('owner.reports') }}">Laporan</a>
                <a href="/owner-users">Pengguna</a>
            </nav>
            <div class="cashier-profile">
                <strong data-payments-user-name>Memuat akun...</strong>
                <span data-payments-user-role>Staf</span>
                <button class="cashier-logout" type="button" data-payments-logout>Keluar</button>
            </div>
        </aside>

        <main class="cashier-main">
            <header class="owner-heading">
                <div>
                    <span class="cashier-role">PEMBAYARAN</span>
                    <h1>Daftar Pembayaran</h1>
                    <p>Perbarui status lunas atau belum dibayar pada pesanan.</p>
                </div>
                <div class="owner-heading-actions">
                    <button class="owner-refresh" type="button" data-payments-refresh>Muat ulang</button>
                </div>
            </header>

            <p class="owner-feedback" data-payments-feedback role="status" aria-live="polite" hidden></p>

            <section class="orders-summary" aria-label="Ringkasan pembayaran">
                <article class="orders-summary-card orders-summary-pending">
                    <span>Belum dibayar</span>
                    <strong data-payments-unpaid-count>0</strong>
                    <small data-payments-unpaid-total>Rp0</small>
                </article>
                <article class="orders-summary-card orders-summary-active">
                    <span>Lunas</span>
                    <strong data-payments-paid-count>0</strong>
                    <small data-payments-paid-total>Rp0</small>
                </article>
                <article class="orders-summary-card">
                    <span>Total tercatat</span>
                    <strong data-payments-order-count>0</strong>
                    <small>Pesanan dengan status pembayaran</small>
                </article>
            </section>

            <section class="owner-panel owner-users-panel" aria-labelledby="payments-list-title">
                <div class="owner-panel-heading customers-list-heading">
                    <div>
                        <h2 id="payments-list-title">Transaksi pesanan</h2>
                        <p data-payments-count>Memuat pembayaran...</p>
                    </div>
                    <label class="orders-search" for="payments-search">
                        Cari pesanan
                        <input id="payments-search" type="search" data-payments-search placeholder="Kode atau nama pelanggan">
                    </label>
                </div>
                <nav class="orders-status-tabs payment-status-tabs" aria-label="Filter pembayaran">
                    <button class="is-current" type="button" data-payment-filter="all" aria-pressed="true">Semua</button>
                    <button type="button" data-payment-filter="unpaid" aria-pressed="false">Belum dibayar</button>
                    <button type="button" data-payment-filter="paid" aria-pressed="false">Lunas</button>
                </nav>
                <div class="owner-table-scroll">
                    <table class="owner-table payment-table">
                        <thead>
                            <tr>
                                <th>Kode order</th>
                                <th>Pelanggan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Metode</th>
                                <th>Nominal dibayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-payments-list>
                            <tr><td class="owner-empty" colspan="8">Memuat pembayaran...</td></tr>
                        </tbody>
                    </table>
                </div>
                <nav class="orders-status-tabs orders-pagination" aria-label="Halaman pembayaran" data-payments-pagination>
                    <button type="button" data-payments-page-previous disabled>Sebelumnya</button>
                    <span data-payments-page-label>Halaman 1</span>
                    <button type="button" data-payments-page-next disabled>Berikutnya</button>
                </nav>
            </section>
        </main>

        <template data-payment-row-template>
            <tr>
                <td data-label="Kode order" data-payment-code></td>
                <td data-label="Pelanggan">
                    <span data-payment-customer></span>
                    <small data-payment-phone></small>
                </td>
                <td data-label="Tanggal" data-payment-created></td>
                <td data-label="Total" data-payment-total></td>
                <td data-label="Status"><span class="payment-status-badge" data-payment-status></span></td>
                <td data-label="Metode" data-payment-method></td>
                <td data-label="Nominal dibayar">
                    <span data-payment-amount></span>
                    <small data-payment-paid-at></small>
                </td>
                <td data-label="Aksi">
                    <form class="payment-action-form" data-payment-form>
                        <select name="method" aria-label="Metode pembayaran" required data-payment-method-select>
                            <option value="">Metode</option>
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer</option>
                            <option value="qris">QRIS</option>
                        </select>
                        <button class="owner-button" type="submit">Catat lunas</button>
                    </form>
                    <span data-payment-readonly hidden></span>
                </td>
            </tr>
        </template>
        <template data-payment-empty-template>
            <tr><td class="owner-empty" colspan="8" data-empty-message></td></tr>
        </template>
    </div>
</body>
</html>
