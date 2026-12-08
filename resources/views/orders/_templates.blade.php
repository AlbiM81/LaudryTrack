<template data-order-row-template>
    <tr>
        <td data-label="Kode order" data-order-code></td>
        <td data-label="Pelanggan" data-order-customer></td>
        <td data-label="Layanan">
            <span data-order-service-name></span>
            <small class="order-estimate" data-order-estimate></small>
        </td>
        <td data-label="Jumlah" data-order-quantity></td>
        <td data-label="Total" data-order-total></td>
        <td data-label="Status"><span class="order-status" data-order-status></span></td>
        <td data-label="Ketepatan"><span class="order-timeliness" data-order-timeliness></span></td>
        <td data-label="Aksi">
            <div class="orders-actions">
                <button class="button button-secondary order-action-detail" type="button" data-order-action="detail">Detail</button>
                <button class="button button-secondary order-action-edit" type="button" data-order-action="edit">Ubah</button>
                <button class="button button-secondary order-action-cancel" type="button" data-order-action="cancel">Batalkan</button>
            </div>
        </td>
    </tr>
</template>

<template data-order-empty-template>
    <tr><td class="orders-empty" colspan="8" data-empty-message></td></tr>
</template>

<template data-order-detail-item-template>
    <div class="order-detail-item">
        <dt data-detail-label></dt>
        <dd data-detail-value></dd>
    </div>
</template>

<template data-order-service-option-template>
    <option value="" data-name data-price data-unit data-estimated-days></option>
</template>

<template data-order-item-template>
    <div class="order-form-row" data-order-item-row>
        <div class="order-form-field">
            <label>Layanan</label>
            <select data-order-service required disabled>
                <option value="">Memuat layanan...</option>
            </select>
        </div>
        <div class="order-form-field">
            <label>Jumlah</label>
            <input data-order-quantity type="number" min="0.01" step="0.01" required>
        </div>
        <button class="button button-secondary" type="button" data-order-remove-item>Hapus item</button>
    </div>
</template>

<template data-order-legacy-service-option-template>
    <option value="legacy" data-name data-price data-unit data-estimated-days></option>
</template>
