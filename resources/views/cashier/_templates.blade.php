<template data-cashier-order-row-template>
    <tr>
        <td data-label="Kode" data-order-code></td>
        <td data-label="Pelanggan" data-order-customer></td>
        <td data-label="Layanan" data-order-service-name></td>
        <td data-label="Status"><span class="cashier-status" data-order-status></span></td>
        <td data-label="Ketepatan"><span class="order-timeliness" data-order-timeliness></span></td>
        <td data-label="Aksi">
            <button class="cashier-action" type="button" data-order-advance hidden></button>
            <a class="cashier-action" href="#orders">Detail</a>
        </td>
    </tr>
</template>

<template data-cashier-order-empty-template>
    <tr><td class="cashier-empty" colspan="6" data-empty-message></td></tr>
</template>
