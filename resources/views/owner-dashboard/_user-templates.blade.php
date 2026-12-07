<template data-owner-user-row-template>
    <tr>
        <td data-label="Nama" data-user-name></td>
        <td data-label="Username" data-user-username></td>
        <td data-label="Email" data-user-email></td>
        <td data-label="Status akun"><span class="owner-user-status" data-user-status></span></td>
        <td data-label="Aksi">
            <div class="service-actions">
                <button class="owner-button" type="button" data-user-edit>Ubah</button>
                <button class="owner-button" type="button" data-user-toggle></button>
            </div>
        </td>
    </tr>
</template>

<template data-owner-user-empty-template>
    <tr><td class="owner-empty" colspan="5" data-empty-message></td></tr>
</template>
