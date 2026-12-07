<template data-service-row-template>
    <tr>
        <td data-label="Nama layanan" data-service-name></td>
        <td data-label="Harga" data-service-price></td>
        <td data-label="Satuan" data-service-unit></td>
        <td data-label="Estimasi" data-service-estimate></td>
        <td data-label="Aksi">
            <div class="service-actions">
                <button class="owner-button" type="button" data-service-edit>Ubah</button>
                <button class="owner-button service-delete-button" type="button" data-service-delete>Hapus</button>
            </div>
        </td>
    </tr>
</template>

<template data-service-empty-template>
    <tr><td class="owner-empty" colspan="5" data-empty-message></td></tr>
</template>
