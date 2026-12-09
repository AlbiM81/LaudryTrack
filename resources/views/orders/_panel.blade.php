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

            @include('orders._templates')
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
                <article class="orders-summary-card orders-summary-late">
                    <span>Terlambat</span>
                    <strong data-summary-late>0</strong>
                    <small>Melewati tanggal estimasi</small>
                </article>
            </section>
        @endunless

        <p class="orders-feedback" data-orders-feedback role="status" aria-live="polite" hidden></p>

        <div class="orders-layout">
            <section class="order-editor" id="order-editor" data-order-editor aria-labelledby="order-form-title" hidden>
                <h2 id="order-form-title">Buat pesanan</h2>
                <form id="order-form" data-order-form>
                    <div class="order-form-field">
                        <label for="order-customer-select">Pilih pelanggan tersimpan</label>
                        <select id="order-customer-select" data-order-customer-select>
                            <option value="">Pelanggan baru atau isi manual</option>
                        </select>
                    </div>
                    <div class="order-form-field">
                        <label for="customer_name">Nama pelanggan</label>
                        <input id="customer_name" name="customer_name" maxlength="255" required>
                    </div>
                    <div class="order-form-field">
                        <label for="customer_phone">Nomor telepon / WhatsApp pelanggan</label>
                        <input id="customer_phone" name="customer_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" pattern="\+?[0-9]{8,15}" placeholder="081234567890" required>
                        <small>Nomor diperlukan. Notifikasi otomatis hanya dikirim jika pelanggan menyetujuinya.</small>
                    </div>
                    <label class="order-whatsapp-consent">
                        <input name="customer_whatsapp_opt_in" type="checkbox" value="1">
                        <span>Pelanggan setuju menerima pemberitahuan status pesanan melalui WhatsApp (opsional).</span>
                    </label>
                    <div data-order-items>
                        <div class="order-form-row" data-order-item-row>
                            <div class="order-form-field">
                                <label for="service_id">Layanan</label>
                                <select id="service_id" name="service_id" data-order-service required disabled>
                                    <option value="">Memuat layanan...</option>
                                </select>
                            </div>
                            <div class="order-form-field">
                                <label for="quantity">Jumlah</label>
                                <input id="quantity" name="quantity" data-order-quantity type="number" min="0.01" step="0.01" required>
                            </div>
                            <button class="button button-secondary" type="button" data-order-remove-item hidden>Hapus item</button>
                        </div>
                    </div>
                    <button class="button button-secondary" type="button" data-order-add-item>+ Tambah layanan</button>
                    <p class="order-total-hint" data-order-service-summary aria-live="polite">Pilih layanan untuk melihat harga dan estimasi.</p>
                    <div class="order-form-field" data-order-status-field hidden>
                        <label for="order_status">Status</label>
                        <select id="order_status" name="status">
                            <option value="menunggu" selected>Menunggu</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="diambil">Diambil</option>
                        </select>
                    </div>
                    <p class="order-total-hint">Total harga dihitung dan divalidasi oleh server.</p>
                    <button class="button button-primary" type="submit" data-order-submit disabled>Simpan pesanan</button>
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
                        <button type="button" data-orders-status-tab="terlambat" aria-pressed="false">Terlambat</button>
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
                            <option value="terlambat">Terlambat</option>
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
                                <th>Jumlah</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Ketepatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-orders-list>
                            <tr><td class="orders-empty" colspan="8">Memuat pesanan...</td></tr>
                        </tbody>
                    </table>
                </div>
                <nav class="orders-status-tabs orders-pagination" aria-label="Halaman daftar pesanan" data-orders-pagination>
                    <button type="button" data-orders-page-previous disabled>Sebelumnya</button>
                    <span data-orders-page-label>Halaman 1</span>
                    <button type="button" data-orders-page-next disabled>Berikutnya</button>
                </nav>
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
