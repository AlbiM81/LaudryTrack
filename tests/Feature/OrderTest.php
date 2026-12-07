<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_page_renders_tracking_form_and_login_link(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Pantau cucian Anda tanpa perlu bertanya.')
            ->assertSee('data-public-tracking-form', false)
            ->assertSee('data-tracking-preview-code', false)
            ->assertSee('data-tracking-preview-status', false)
            ->assertDontSee('data-tracking-result', false)
            ->assertSee(route('login'));
    }

    public function test_public_order_tracking_returns_only_public_order_details(): void
    {
        $order = Order::create([
            'order_code' => 'ORD-01JEXAMPLE123456789',
            'customer_name' => 'Budi Santoso',
            'service_type' => 'Cuci Kering',
            'weight_kg' => 2,
            'price_per_kg' => 8000,
            'total' => 16000,
            'status' => 'diproses',
        ]);

        $this->getJson('/api/public/orders/'.$order->order_code)
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'order_code' => $order->order_code,
                    'service_type' => 'Cuci Kering',
                    'status' => 'diproses',
                ],
            ]);

        $this->getJson('/api/public/orders/ORD-UNKNOWN')
            ->assertNotFound()
            ->assertJsonPath('message', 'Pesanan dengan kode tersebut tidak ditemukan.');
    }

    public function test_orders_check_page_renders(): void
    {
        $this->get('/orders')
            ->assertOk()
            ->assertSee('data-orders-app', false)
            ->assertSee('Daftar pesanan');
    }

    public function test_cashier_dashboard_page_renders(): void
    {
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('data-cashier-dashboard', false)
            ->assertSee('Dashboard Kasir')
            ->assertSee('Antrean kerja')
            ->assertSee('Pesanan baru')
            ->assertSee('data-orders-app', false)
            ->assertSee('data-orders-list', false)
            ->assertSee('name="service_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('id="orders" hidden', false)
            ->assertSee('data-orders-status-tab', false)
            ->assertSee('data-dashboard-content', false);
    }

    public function test_owner_dashboard_page_renders(): void
    {
        $this->get('/owner-dashboard')
            ->assertOk()
            ->assertSee('data-owner-dashboard', false)
            ->assertSee('Dashboard Pemilik')
            ->assertSee('data-owner-laundry-name', false)
            ->assertSee('Pesanan perlu perhatian')
            ->assertSee(route('owner.users'), false)
            ->assertDontSee('data-owner-users', false)
            ->assertSee('data-orders-app', false)
            ->assertSee('data-orders-list', false)
            ->assertSee('data-service-manager', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="unit"', false)
            ->assertSee('name="estimated_days"', false)
            ->assertSee('id="orders" hidden', false)
            ->assertSee('data-orders-status-tab', false)
            ->assertSee('data-dashboard-content', false);
    }

    public function test_owner_users_page_renders(): void
    {
        $this->get('/owner-users')
            ->assertOk()
            ->assertSee('data-owner-users-page', false)
            ->assertSee('Daftar akun kasir')
            ->assertSee('data-owner-laundry-name', false)
            ->assertSee('data-owner-user-form', false)
            ->assertSee('data-owner-user-new', false)
            ->assertSee('data-owner-users', false)
            ->assertSee('data-owner-user-row-template', false)
            ->assertSee('Email');
    }

    public function test_cashier_can_create_read_update_and_cancel_orders(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);

        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Budi',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 2.5,
                'price_per_kg' => 8000,
            ])
            ->assertCreated()
            ->assertJsonPath('data.customer_name', 'Budi')
            ->assertJsonPath('data.total', '20000.00')
            ->assertJsonPath('data.status', 'menunggu');

        $orderId = $created->json('data.id');
        $orderCode = $created->json('data.order_code');
        $this->assertStringStartsWith('ORD-', $orderCode);
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'order_code' => $orderCode,
            'total' => '20000.00',
        ]);

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/orders/'.$orderId)
            ->assertOk()
            ->assertJsonPath('data.order_code', $orderCode);

        $this->patchJson('/api/orders/'.$orderId, [
            'weight_kg' => 3,
            'status' => 'diproses',
        ])
            ->assertOk()
            ->assertJsonPath('data.total', '24000.00')
            ->assertJsonPath('data.status', 'diproses')
            ->assertJsonPath('data.order_code', $orderCode);

        $this->deleteJson('/api/orders/'.$orderId)
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'order_code' => $orderCode,
            'status' => 'dibatalkan',
        ]);
        $this->patchJson('/api/orders/'.$orderId, ['customer_name' => 'Nama baru'])
            ->assertUnprocessable();
    }

    public function test_order_codes_are_unique_and_total_is_calculated_by_the_server(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $payload = [
            'customer_name' => 'Siti',
            'service_type' => 'Cuci Setrika',
            'weight_kg' => 1.25,
            'price_per_kg' => 10000,
            'total' => 1,
            'order_code' => 'CUSTOM-CODE',
        ];

        $first = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.total', '12500.00');
        $second = $this->postJson('/api/orders', $payload)->assertCreated();

        $this->assertNotSame($first->json('data.order_code'), $second->json('data.order_code'));
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_only_staff_can_access_orders_and_invalid_order_values_are_rejected(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->postJson('/api/orders', [])->assertUnauthorized();

        $ownerlessUser = User::factory()->create();
        $ownerlessUser->syncRoles([]);

        $this->actingAs($ownerlessUser, 'sanctum')
            ->getJson('/api/orders')
            ->assertForbidden();

        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Budi',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 0,
                'price_per_kg' => 8000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weight_kg');
    }

    public function test_owner_can_read_orders_but_cannot_create_update_or_cancel_them(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Dina',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 2,
                'price_per_kg' => 7000,
            ])
            ->assertCreated();
        $orderId = $created->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/orders/'.$orderId)->assertOk();
        $this->postJson('/api/orders', [
            'customer_name' => 'Tidak boleh',
            'service_type' => 'Cuci',
            'weight_kg' => 1,
            'price_per_kg' => 1000,
        ])->assertForbidden();
        $this->patchJson('/api/orders/'.$orderId, ['status' => 'selesai'])->assertForbidden();
        $this->deleteJson('/api/orders/'.$orderId)->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'menunggu',
        ]);
    }

    public function test_orders_are_isolated_between_owners_and_keep_public_tracking(): void
    {
        $firstOwner = User::factory()->create();
        $firstOwner->syncRoles(['PEMILIK']);
        $secondOwner = User::factory()->create();
        $secondOwner->syncRoles(['PEMILIK']);
        $firstCashier = User::factory()->create(['owner_id' => $firstOwner->id]);
        $secondCashier = User::factory()->create(['owner_id' => $secondOwner->id]);

        $order = $this->actingAs($firstCashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Pelanggan Pertama',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 2,
                'price_per_kg' => 8000,
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($secondCashier, 'sanctum')
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/orders/'.$order['id'])->assertNotFound();
        $this->patchJson('/api/orders/'.$order['id'], ['status' => 'selesai'])->assertNotFound();
        $this->deleteJson('/api/orders/'.$order['id'])->assertNotFound();

        $this->getJson('/api/public/orders/'.$order['order_code'])
            ->assertOk()
            ->assertJsonPath('data.order_code', $order['order_code']);
    }

    public function test_orders_cannot_use_another_owners_service(): void
    {
        $firstOwner = User::factory()->create();
        $firstOwner->syncRoles(['PEMILIK']);
        $secondOwner = User::factory()->create();
        $secondOwner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $firstOwner->id]);
        $otherService = Service::create([
            'owner_id' => $secondOwner->id,
            'name' => 'Layanan Tetangga',
            'price' => 12000,
            'unit' => 'kg',
            'estimated_days' => 2,
        ]);

        $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Budi',
                'service_id' => $otherService->id,
                'quantity' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('service_id');
    }
}
