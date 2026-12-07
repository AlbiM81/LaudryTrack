<template data-owner-order-row-template>
    <tr>
        <td data-label="Kode" data-order-code></td>
        <td data-label="Pelanggan" data-order-customer></td>
        <td data-label="Status"><span class="owner-order-status" data-order-status></span></td>
        <td data-label="Layanan" data-order-service-name></td>
        <td data-label="Estimasi" data-order-estimate></td>
        <td data-label="Ketepatan"><span class="order-timeliness" data-order-timeliness></span></td>
    </tr>
</template>

<template data-owner-order-empty-template>
    <tr><td class="owner-empty" colspan="6" data-empty-message></td></tr>
</template>

<template data-owner-chart-day-template>
    <div class="owner-chart-day">
        <span class="owner-chart-bar" data-chart-bar></span>
        <span class="owner-chart-label" data-chart-label></span>
    </div>
</template>
