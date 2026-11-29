<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102f42">
    <title>Pesanan - LaundryTrack</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="orders-page">
    <div class="orders-app" data-orders-app>
        <header class="orders-header">
            <a class="brand" href="{{ route('login') }}">LaundryTrack</a>
            <div class="orders-account">
                <span data-orders-user></span>
                <button class="button button-secondary orders-logout" type="button" data-orders-logout>Keluar</button>
            </div>
        </header>

        <main class="orders-main">
            <div class="orders-title">
                <div>
                    <p class="orders-eyebrow">Pengelolaan laundry</p>
                    <h1>Pesanan</h1>
                    <p>Lihat dan kelola pesanan. Total dihitung otomatis berdasarkan berat dan harga per kg.</p>
                </div>
                <a class="orders-back-link" href="{{ route('login') }}">Kembali ke akun</a>
            </div>

            <section class="orders-summary" aria-label="Ringkasan pesanan">
                <article class="orders-summary-card">
                    <span>Total pesanan</span>
                    <strong data-summary-total>0</strong>
                    <small>Semua pesanan tercatat</small>
                </article>
                <article class="orders-summary-card orders-summary-active">
                    <span>Pesanan aktif</span>
                    <strong data-summary-active>0</strong>
                    <small>Belum dibatalkan atau diambil</small>
                </article>
                <article class="orders-summary-card orders-summary-pending">
                    <span>Menunggu</span>
                    <strong data-summary-pending>0</strong>
                    <small>Perlu segera diproses</small>
                </article>
            </section>

            <p class="orders-feedback" data-orders-feedback role="status" aria-live="polite" hidden></p>

            <div class="orders-layout">
                <section class="order-editor" data-order-editor aria-labelledby="order-form-title">
                    <h2 id="order-form-title">Buat pesanan</h2>
                    <form id="order-form" data-order-form>
                        <div class="order-form-field">
                            <label for="customer_name">Nama pelanggan</label>
                            <input id="customer_name" name="customer_name" maxlength="255" required>
                        </div>
                        <div class="order-form-field">
                            <label for="service_type">Jenis layanan</label>
                            <input id="service_type" name="service_type" maxlength="100" placeholder="Contoh: Cuci Kering" required>
                        </div>
                        <div class="order-form-row">
                            <div class="order-form-field">
                                <label for="weight_kg">Berat (kg)</label>
                                <input id="weight_kg" name="weight_kg" type="number" min="0.01" step="0.01" required>
                            </div>
                            <div class="order-form-field">
                                <label for="price_per_kg">Harga per kg (Rp)</label>
                                <input id="price_per_kg" name="price_per_kg" type="number" min="0" step="0.01" required>
                            </div>
                        </div>
                        <div class="order-form-field">
                            <label for="order_status">Status</label>
                            <select id="order_status" name="status">
                                <option value="menunggu">Menunggu</option>
                                <option value="diproses">Diproses</option>
                                <option value="selesai">Selesai</option>
                                <option value="diambil">Diambil</option>
                            </select>
                        </div>
                        <p class="order-total-hint">Total harga dihitung dan divalidasi oleh server.</p>
                        <button class="button button-primary" type="submit" data-order-submit>Simpan pesanan</button>
                        <button class="button button-secondary order-cancel-edit" type="button" data-order-cancel-edit hidden>Batal mengubah</button>
                    </form>
                </section>

                <section class="orders-list-panel" aria-labelledby="orders-list-title">
                    <div class="orders-list-heading">
                        <div>
                            <h2 id="orders-list-title">Daftar pesanan</h2>
                            <p data-orders-count>Memuat pesanan...</p>
                        </div>
                        <button class="button button-secondary orders-refresh" type="button" data-orders-refresh>Muat ulang</button>
                    </div>
                    <p class="owner-readonly-note" data-owner-note hidden>Mode Pemilik: hanya dapat melihat pesanan.</p>
                    <div class="orders-filters">
                        <label class="orders-search">
                            <span>Cari pesanan</span>
                            <input type="search" data-orders-search placeholder="Kode, pelanggan, atau layanan">
                        </label>
                        <label class="orders-status-filter">
                            <span>Filter status</span>
                            <select data-orders-status-filter>
                                <option value="">Semua status</option>
                                <option value="menunggu">Menunggu</option>
                                <option value="diproses">Diproses</option>
                                <option value="selesai">Selesai</option>
                                <option value="diambil">Diambil</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </label>
                    </div>
                    <div class="orders-table-scroll">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Kode order</th>
                                    <th>Pelanggan</th>
                                    <th>Layanan</th>
                                    <th>Berat</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody data-orders-list>
                                <tr><td class="orders-empty" colspan="7">Memuat pesanan...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section class="order-detail-panel" data-order-detail-panel aria-labelledby="order-detail-title" hidden>
                <div class="order-detail-heading">
                    <h2 id="order-detail-title">Detail pesanan</h2>
                    <button class="button button-secondary order-detail-close" type="button" data-order-detail-close>Tutup</button>
                </div>
                <dl class="order-detail-grid" data-order-detail></dl>
            </section>
        </main>
    </div>
</body>
</html>
