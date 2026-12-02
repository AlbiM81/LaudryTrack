<div class="orders-app {{ $embedded ? 'orders-embedded' : '' }}" data-orders-app @if ($embedded) id="orders" hidden @endif>
    @unless ($embedded)
        <header class="orders-header">
            <a class="brand" href="{{ route('dashboard') }}" data-orders-dashboard-home>LaundryTrack</a>
            <div class="orders-account">
                <span data-orders-user></span>
                <button class="button button-secondary orders-logout" type="button" data-orders-logout>Keluar</button>
            </div>
        </header>
    @endunless

    <div class="orders-main {{ $embedded ? 'orders-main-embedded' : '' }}">
        <div class="orders-title">
            <div>
                <p class="orders-eyebrow"><span class="orders-role-badge" data-orders-role-label>Pengguna</span> Pengelolaan laundry</p>
                <h1>{{ $embedded ? 'Daftar pesanan' : 'Pesanan' }}</h1>
                <p>Perbarui status cucian dan pantau seluruh pesanan.</p>
            </div>
            <div class="orders-title-actions">
                <button class="orders-new-order-link" type="button" data-orders-new-order aria-controls="order-editor" aria-expanded="false" hidden>+ Pesanan baru</button>
                @unless ($embedded)
                    <a class="orders-back-link" href="{{ route('dashboard') }}" data-orders-dashboard-link>Dashboard Kasir</a>
                @endunless
            </div>
        </div>

        @unless ($embedded)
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
        @endunless

        <p class="orders-feedback" data-orders-feedback role="status" aria-live="polite" hidden></p>

        <div class="orders-layout">
            <section class="order-editor" id="order-editor" data-order-editor aria-labelledby="order-form-title" hidden>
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
                <div class="orders-toolbar">
                    <nav class="orders-status-tabs" aria-label="Filter status pesanan">
                        <button class="is-current" type="button" data-orders-status-tab="" aria-pressed="true">Semua</button>
                        <button type="button" data-orders-status-tab="menunggu" aria-pressed="false">Menunggu</button>
                        <button type="button" data-orders-status-tab="diproses" aria-pressed="false">Diproses</button>
                        <button type="button" data-orders-status-tab="selesai" aria-pressed="false">Selesai</button>
                        <button type="button" data-orders-status-tab="diambil" aria-pressed="false">Diambil</button>
                        <button type="button" data-orders-status-tab="dibatalkan" aria-pressed="false">Dibatalkan</button>
                    </nav>
                    <label class="orders-search">
                        <span class="visually-hidden">Cari pesanan</span>
                        <input type="search" data-orders-search placeholder="Cari kode atau nama pelanggan">
                    </label>
                    <select class="visually-hidden" data-orders-status-filter aria-label="Filter status pesanan" hidden>
                            <option value="">Semua status</option>
                            <option value="menunggu">Menunggu</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="diambil">Diambil</option>
                            <option value="dibatalkan">Dibatalkan</option>
                    </select>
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
    </div>
</div>
