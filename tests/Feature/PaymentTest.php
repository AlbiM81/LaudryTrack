<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_page_renders_for_staff(): void
    {
        $staff = User::factory()->create();
        $staff->syncRoles(['KASIR']);

        $this->actingAs($staff)
            ->get('/payments')
            ->assertOk()
            ->assertSee('data-payments-page', false)
            ->assertSee('Daftar Pembayaran')
            ->assertSee('Belum dibayar')
            ->assertSee('Lunas')
            ->assertSee(route('owner.reports'), false)
            ->assertSee('orders-pagination', false)
            ->assertSee('Tunai')
            ->assertSee('Transfer')
            ->assertSee('QRIS');
    }

    public function test_payment_list_is_paginated_with_complete_aggregates(): void
    {
        [$owner, $cashier] = $this->createOwnerAndCashier();
        $paidOrder = $this->createOrder($owner);
        $paidOrder->update([
            'payment_status' => 'lunas',
            'payment_amount' => 5000,
            'payment_method' => 'tunai',
        ]);
        $this->createOrder($owner);
        $this->createOrder($owner);

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/orders/payments?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.summary.total', 3)
            ->assertJsonPath('meta.summary.paid_count', 1)
            ->assertJsonPath('meta.summary.unpaid_count', 2)
            ->assertJsonPath('meta.summary.paid_total', 5000)
            ->assertJsonPath('meta.summary.unpaid_total', 10000)
            ->assertJsonMissingPath('data.0.items')
            ->assertJsonMissingPath('data.0.status_histories')
            ->assertJsonMissingPath('data.0.notifications');
    }

    public function test_cashier_can_record_a_single_full_payment(): void
    {
        [$owner, $cashier] = $this->createOwnerAndCashier();
        $order = $this->createOrder($owner);

        $response = $this->actingAs($cashier, 'sanctum')
            ->postJson("/api/orders/{$order->id}/payment", ['method' => 'qris'])
            ->assertOk()
            ->assertJsonPath('message', 'Pembayaran berhasil dicatat.')
            ->assertJsonPath('data.payment_status', 'lunas')
            ->assertJsonPath('data.payment_method', 'qris');

        $this->assertNotNull($response->json('data.paid_at'));
        $this->assertSame('5000.00', $response->json('data.payment_amount'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'lunas',
            'payment_method' => 'qris',
        ]);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_cashier_can_update_payment_status_and_amount(): void
    {
        [$owner, $cashier] = $this->createOwnerAndCashier();
        $order = $this->createOrder($owner);

        $this->actingAs($cashier, 'sanctum')
            ->postJson("/api/orders/{$order->id}/payment", ['method' => 'transfer'])
            ->assertOk()
            ->assertJsonPath('data.payment_amount', '5000.00');

        $this->patchJson("/api/orders/{$order->id}/payment", ['status' => 'belum_dibayar'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'belum_dibayar')
            ->assertJsonPath('data.payment_amount', '0.00')
            ->assertJsonPath('data.payment_method', null)
            ->assertJsonPath('data.paid_at', null);

        $this->patchJson("/api/orders/{$order->id}/payment", [
            'status' => 'lunas',
            'method' => 'qris',
        ])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'lunas')
            ->assertJsonPath('data.payment_amount', '5000.00')
            ->assertJsonPath('data.payment_method', 'qris');
    }

    public function test_payment_cannot_be_recorded_twice_or_for_a_cancelled_order(): void
    {
        [$owner, $cashier] = $this->createOwnerAndCashier();
        $paidOrder = $this->createOrder($owner);
        $cancelledOrder = $this->createOrder($owner, 'dibatalkan');

        $this->actingAs($cashier, 'sanctum')
            ->postJson("/api/orders/{$paidOrder->id}/payment", ['method' => 'tunai'])
            ->assertOk();
        $this->postJson("/api/orders/{$paidOrder->id}/payment", ['method' => 'tunai'])
            ->assertUnprocessable();
        $this->patchJson("/api/orders/{$paidOrder->id}", ['weight_kg' => 2])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Total pesanan yang sudah lunas tidak dapat diubah.');
        $this->postJson("/api/orders/{$cancelledOrder->id}/payment", ['method' => 'tunai'])
            ->assertUnprocessable();
    }

    public function test_only_cashiers_can_record_payments_for_their_laundry(): void
    {
        [$owner] = $this->createOwnerAndCashier();
        $order = $this->createOrder($owner);
        $otherOwner = User::factory()->create();
        $otherOwner->syncRoles(['PEMILIK']);
        $otherCashier = User::factory()->create(['owner_id' => $otherOwner->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/orders/{$order->id}/payment", ['method' => 'transfer'])
            ->assertForbidden();

        $this->actingAs($otherCashier, 'sanctum')
            ->postJson("/api/orders/{$order->id}/payment", ['method' => 'transfer'])
            ->assertNotFound();
    }

    public function test_payment_method_must_be_supported(): void
    {
        [$owner, $cashier] = $this->createOwnerAndCashier();
        $order = $this->createOrder($owner);

        $this->actingAs($cashier, 'sanctum')
            ->postJson("/api/orders/{$order->id}/payment", ['method' => 'cek'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('method');
    }

    private function createOwnerAndCashier(): array
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);

        return [$owner, $cashier];
    }

    private function createOrder(User $owner, string $status = 'menunggu'): Order
    {
        return Order::create([
            'owner_id' => $owner->id,
            'order_code' => 'ORD-'.Str::ulid(),
            'customer_name' => 'Siti Aminah',
            'customer_phone' => '628123456789',
            'service_type' => 'Cuci Kering',
            'weight_kg' => 1,
            'price_per_kg' => 5000,
            'total' => 5000,
            'status' => $status,
        ]);
    }
}
