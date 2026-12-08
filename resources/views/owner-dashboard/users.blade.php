<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3efe7">
    <title>Pengguna - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="owner-page">
    <div class="owner-app" data-owner-users-page>
        <aside class="owner-sidebar">
            <a class="owner-brand" href="{{ route('owner.dashboard') }}">LaundryTrack</a>
            <p class="owner-laundry-name" data-owner-laundry-name>Memuat nama laundry...</p>
            <nav class="owner-nav" aria-label="Navigasi pemilik">
                <a href="{{ route('owner.dashboard') }}">Dashboard</a>
                <a href="{{ route('owner.dashboard') }}#orders">Pesanan</a>
                <a href="{{ route('owner.dashboard') }}#services">Layanan</a>
                <a href="{{ route('customers.page') }}">Pelanggan</a>
                <a href="{{ route('payments.page') }}">Pembayaran</a>
                <a href="{{ route('owner.reports') }}">Laporan</a>
                <a class="is-current" href="{{ route('owner.users') }}" aria-current="page">Pengguna</a>
            </nav>
            <div class="owner-profile">
                <strong data-owner-users-name>Memuat akun...</strong>
                <span>Pemilik</span>
                <button class="owner-logout" type="button" data-owner-users-logout>Keluar</button>
            </div>
        </aside>

        <main class="owner-main">
            <header class="owner-heading">
                <div>
                    <span class="owner-role">PEMILIK</span>
                    <h1>Pengguna</h1>
                    <p>Kelola akun kasir dan status aksesnya.</p>
                </div>
                <button class="owner-refresh" type="button" data-owner-users-refresh>Muat ulang</button>
            </header>

            <p class="owner-feedback" data-owner-users-feedback role="alert" aria-live="polite" hidden></p>

            <section class="owner-panel owner-users-panel" aria-labelledby="owner-user-form-title">
                <div class="owner-panel-heading">
                    <div>
                        <h2 id="owner-user-form-title">Tambah akun kasir</h2>
                        <p>Buat akun baru untuk staf laundry.</p>
                    </div>
                    <button class="owner-button" type="button" data-owner-user-new>+ Tambah pengguna</button>
                </div>

                <form class="service-form" data-owner-user-form hidden>
                    <div class="service-form-grid">
                        <div class="order-form-field">
                            <label for="owner-user-name">Nama</label>
                            <input id="owner-user-name" name="name" maxlength="255" required>
                        </div>
                        <div class="order-form-field">
                            <label for="owner-user-username">Username</label>
                            <input id="owner-user-username" name="username" maxlength="100" autocomplete="username" required>
                        </div>
                        <div class="order-form-field">
                            <label for="owner-user-email">Email</label>
                            <input id="owner-user-email" name="email" type="email" maxlength="255" autocomplete="email" required>
                        </div>
                        <div class="order-form-field">
                            <label for="owner-user-password">Kata sandi</label>
                            <div class="password-control">
                                <input id="owner-user-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                                <button class="password-toggle" type="button" data-password-toggle="owner-user-password" data-password-label="kata sandi" aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button>
                            </div>
                        </div>
                        <div class="order-form-field">
                            <label for="owner-user-password-confirmation">Konfirmasi kata sandi</label>
                            <div class="password-control">
                                <input id="owner-user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                                <button class="password-toggle" type="button" data-password-toggle="owner-user-password-confirmation" data-password-label="konfirmasi kata sandi" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">Lihat</button>
                            </div>
                        </div>
                    </div>
                    <div class="service-form-actions">
                        <button class="owner-button" type="submit" data-owner-user-submit>Simpan pengguna</button>
                        <button class="owner-button" type="button" data-owner-user-cancel>Batal</button>
                    </div>
                </form>
            </section>

            <section class="owner-panel owner-users-panel" aria-labelledby="owner-users-title">
                <div class="owner-panel-heading">
                    <div>
                        <h2 id="owner-users-title">Daftar akun kasir</h2>
                        <p data-owner-users-count>Memuat pengguna...</p>
                    </div>
                </div>
                <div class="owner-table-scroll">
                    <table class="owner-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Status akun</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-owner-users>
                            <tr><td class="owner-empty" colspan="5">Memuat pengguna...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        @include('owner-dashboard._user-templates')
    </div>
</body>
</html>
