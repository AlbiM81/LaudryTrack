<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Pelanggan - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="cashier-page">
    <div class="cashier-app" data-customers-page>
        <aside class="cashier-sidebar">
            <a class="cashier-brand" href="/dashboard" data-customers-dashboard-link>LaundryTrack</a>
            <nav class="cashier-nav" aria-label="Navigasi kasir" data-customers-cashier-nav>
                <a href="/dashboard" data-customers-dashboard-link>Dashboard</a>
                <a href="/dashboard#orders" data-customers-orders-link>Pesanan</a>
                <a class="is-current" href="{{ route('customers.page') }}" aria-current="page">Pelanggan</a>
                <a href="{{ route('payments.page') }}">Pembayaran</a>
            </nav>
            <nav class="owner-nav" aria-label="Navigasi pemilik" data-customers-owner-nav hidden>
                <a href="/owner-dashboard" data-customers-dashboard-link>Dashboard</a>
                <a href="/owner-dashboard#orders" data-customers-orders-link>Pesanan</a>
                <a href="/owner-dashboard#services">Layanan</a>
                <a class="is-current" href="{{ route('customers.page') }}" aria-current="page">Pelanggan</a>
                <a href="{{ route('payments.page') }}">Pembayaran</a>
                <span aria-disabled="true" title="Laporan belum tersedia">Laporan</span>
                <a href="/owner-users">Pengguna</a>
            </nav>
            <div class="cashier-profile">
                <strong data-customers-user-name>Memuat akun...</strong>
                <span data-customers-user-role>Staf</span>
                <button class="cashier-logout" type="button" data-customers-logout>Keluar</button>
            </div>
        </aside>

        <main class="cashier-main">
            <header class="owner-heading">
                <div>
                    <span class="cashier-role">PELANGGAN</span>
                    <h1>Data Pelanggan</h1>
                    <p>Kelola nama dan nomor telepon pelanggan laundry.</p>
                </div>
                <div class="owner-heading-actions">
                    <button class="owner-refresh" type="button" data-customers-refresh>Muat ulang</button>
                    <button class="owner-button" type="button" data-customer-new hidden>+ Tambah pelanggan</button>
                </div>
            </header>

            <p class="owner-feedback" data-customers-feedback role="status" aria-live="polite" hidden></p>

            <section class="owner-panel owner-users-panel" data-customer-form-panel aria-labelledby="customer-form-title" hidden>
                <div class="owner-panel-heading">
                    <div>
                        <h2 id="customer-form-title">Tambah pelanggan</h2>
                        <p>Isi nama dan nomor telepon yang bisa dihubungi.</p>
                    </div>
                </div>
                <form class="service-form" data-customer-form hidden>
                    <div class="service-form-grid">
                        <div class="order-form-field">
                            <label for="customer-name">Nama pelanggan</label>
                            <input id="customer-name" name="name" maxlength="255" autocomplete="name" required>
                        </div>
                        <div class="order-form-field">
                            <label for="customer-phone">Nomor telepon</label>
                            <input id="customer-phone" name="phone_number" type="tel" maxlength="30" autocomplete="tel" required>
                        </div>
                    </div>
                    <div class="service-form-actions">
                        <button class="owner-button" type="submit" data-customer-submit>Simpan pelanggan</button>
                        <button class="owner-button" type="button" data-customer-cancel>Batal</button>
                    </div>
                </form>
            </section>

            <section class="owner-panel owner-users-panel" aria-labelledby="customers-list-title">
                <div class="owner-panel-heading customers-list-heading">
                    <div>
                        <h2 id="customers-list-title">Daftar pelanggan</h2>
                        <p data-customers-count>Memuat pelanggan...</p>
                    </div>
                    <label class="orders-search" for="customers-search">
                        Cari pelanggan
                        <input id="customers-search" type="search" data-customers-search placeholder="Nama atau nomor telepon">
                    </label>
                </div>
                <div class="owner-table-scroll">
                    <table class="owner-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Nomor telepon</th>
                                <th>Terdaftar</th>
                                <th data-customer-actions-heading>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-customers-list>
                            <tr><td class="owner-empty" colspan="4">Memuat pelanggan...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        <template data-customer-row-template>
            <tr>
                <td data-label="Nama" data-customer-name></td>
                <td data-label="Nomor telepon" data-customer-phone></td>
                <td data-label="Terdaftar" data-customer-created></td>
                <td data-label="Aksi" data-customer-actions>
                    <div class="service-actions">
                        <button class="owner-button" type="button" data-customer-edit>Ubah</button>
                        <button class="owner-button service-delete-button" type="button" data-customer-delete>Hapus</button>
                    </div>
                </td>
            </tr>
        </template>
        <template data-customer-empty-template>
            <tr><td class="owner-empty" colspan="4" data-empty-message></td></tr>
        </template>
    </div>
</body>
</html>
