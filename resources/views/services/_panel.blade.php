<section class="owner-panel owner-services-page" id="services" data-service-manager hidden aria-labelledby="services-title">
    <div class="owner-panel-heading">
        <div>
            <h2 id="services-title">Kelola layanan</h2>
            <p data-services-count>Memuat layanan...</p>
        </div>
        <button class="owner-button" type="button" data-service-new>+ Tambah layanan</button>
    </div>

    <p class="owner-feedback" data-services-feedback role="status" aria-live="polite" hidden></p>

    <form class="service-form" data-service-form hidden>
        <div class="service-form-grid">
            <div class="order-form-field">
                <label for="service-name">Nama layanan</label>
                <input id="service-name" name="name" maxlength="100" placeholder="Contoh: Cuci kering" required>
            </div>
            <div class="order-form-field">
                <label for="service-price">Harga per satuan (Rp)</label>
                <input id="service-price" name="price" type="number" min="0" step="0.01" required>
            </div>
            <div class="order-form-field">
                <label for="service-unit">Satuan</label>
                <input id="service-unit" name="unit" maxlength="30" placeholder="kg, pcs, pasang" required>
            </div>
            <div class="order-form-field">
                <label for="service-estimated-days">Estimasi (hari)</label>
                <input id="service-estimated-days" name="estimated_days" type="number" min="1" max="365" step="1" required>
            </div>
        </div>
        <div class="service-form-actions">
            <button class="owner-button" type="submit" data-service-submit>Simpan layanan</button>
            <button class="owner-button" type="button" data-service-cancel hidden>Batal</button>
        </div>
    </form>

    <div class="owner-table-scroll">
        <table class="owner-table">
            <thead>
                <tr>
                    <th>Nama layanan</th>
                    <th>Harga</th>
                    <th>Satuan</th>
                    <th>Estimasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody data-services-list>
                <tr><td class="owner-empty" colspan="5">Memuat layanan...</td></tr>
            </tbody>
        </table>
    </div>

    @include('services._templates')
</section>
