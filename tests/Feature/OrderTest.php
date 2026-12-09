<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\WhatsAppCloudApi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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
                    'estimated_ready_at' => null,
                    'is_late' => false,
                ],
            ]);

        $this->getJson('/api/public/orders/ORD-UNKNOWN')
            ->assertNotFound()
            ->assertJsonPath('message', 'Pesanan dengan kode tersebut tidak ditemukan.');
    }

    public function test_orders_check_page_renders(): void
    {
        $cashier = User::factory()->create();
        $cashier->syncRoles(['KASIR']);

        $this->actingAs($cashier)
            ->get('/orders')
            ->assertOk()
            ->assertSee('data-orders-app', false)
            ->assertSee('Daftar pesanan')
            ->assertSee('orders-pagination', false);
    }

    public function test_cashier_dashboard_page_renders(): void
    {
        $cashier = User::factory()->create();
        $cashier->syncRoles(['KASIR']);

        $this->actingAs($cashier)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-cashier-dashboard', false)
            ->assertSee('Dashboard Kasir')
            ->assertSee('Antrean kerja')
            ->assertDontSee('data-dashboard-view-link="order-form"', false)
            ->assertSee('Pesanan baru')
            ->assertSee('data-orders-app', false)
            ->assertSee('data-orders-list', false)
            ->assertSee('name="service_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('name="customer_phone"', false)
            ->assertSee('data-order-customer-select', false)
            ->assertSee('name="customer_whatsapp_opt_in"', false)
            ->assertSee('data-cashier-late', false)
            ->assertSee('data-order-timeliness', false)
            ->assertSee('Ketepatan')
            ->assertSee('id="orders" hidden', false)
            ->assertSee('data-orders-status-tab="terlambat"', false)
            ->assertSee('data-dashboard-content', false);
    }

    public function test_owner_dashboard_page_renders(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);

        $this->actingAs($owner)
            ->get('/owner-dashboard')
            ->assertOk()
            ->assertSee('data-owner-dashboard', false)
            ->assertSee('Dashboard Pemilik')
            ->assertSee('data-owner-laundry-name', false)
            ->assertSee('data-owner-late', false)
            ->assertSee('Ketepatan')
            ->assertSee('Pesanan perlu perhatian')
            ->assertSee(route('owner.reports'), false)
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
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);

        $this->actingAs($owner)
            ->get('/owner-users')
            ->assertOk()
            ->assertSee('data-owner-users-page', false)
            ->assertSee('Daftar akun kasir')
            ->assertSee('data-owner-laundry-name', false)
            ->assertSee('data-owner-user-form', false)
            ->assertSee('data-owner-user-new', false)
            ->assertSee('data-owner-users', false)
            ->assertSee('data-owner-user-row-template', false)
            ->assertSee('data-password-toggle="owner-user-password"', false)
            ->assertSee('data-password-toggle="owner-user-password-confirmation"', false)
            ->assertSee('Email');
    }

    public function test_owner_reports_page_renders(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);

        $this->actingAs($owner)
            ->get('/owner-reports')
            ->assertOk()
            ->assertSee('data-owner-reports-page', false)
            ->assertSee('Laporan')
            ->assertSee('data-owner-report-form', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false)
            ->assertSee('data-report-orders', false)
            ->assertSee('orders-pagination', false);
    }

    public function test_cashier_can_create_read_update_and_cancel_orders(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);

        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Budi',
                'customer_phone' => '08123456789',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 2.5,
                'price_per_kg' => 8000,
            ])
            ->assertCreated()
            ->assertJsonPath('data.customer_name', 'Budi')
            ->assertJsonPath('data.total', '20000.00')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.customer_phone', '628123456789');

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
            'customer_phone' => '08123456789',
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

    public function test_orders_index_is_paginated_and_does_not_eager_load_detail_relations(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $firstOrder = null;
        foreach (range(1, 3) as $number) {
            $order = Order::create([
                'owner_id' => $owner->id,
                'order_code' => 'ORD-INDEX-'.$number,
                'customer_name' => "Pelanggan {$number}",
                'service_type' => 'Cuci Kering',
                'weight_kg' => 1,
                'price_per_kg' => 8000,
                'total' => 8000,
                'status' => 'menunggu',
            ]);
            $firstOrder ??= $order;
        }
        $firstOrder->items()->create([
            'service_name' => 'Cuci Kering',
            'quantity' => 1,
            'unit' => 'kg',
            'unit_price' => 8000,
            'estimated_days' => 2,
            'subtotal' => 8000,
        ]);
        $firstOrder->statusHistories()->create(['to_status' => 'menunggu']);

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/orders?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.summary.total', 3)
            ->assertJsonMissingPath('data.0.items')
            ->assertJsonMissingPath('data.0.status_histories')
            ->assertJsonMissingPath('data.0.notifications');

        $this->getJson('/api/orders?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);

        $this->getJson('/api/orders?status=menunggu&search=INDEX-2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_code', 'ORD-INDEX-2');
    }

    public function test_dashboard_endpoint_returns_aggregates_and_bounded_order_lists(): void
    {
        $this->travelTo(Carbon::parse('2026-03-10 12:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);

        foreach (range(1, 11) as $number) {
            Order::create([
                'owner_id' => $owner->id,
                'order_code' => 'ORD-DASH-'.$number,
                'customer_name' => "Pelanggan {$number}",
                'service_type' => 'Cuci Kering',
                'weight_kg' => 1,
                'price_per_kg' => 8000,
                'total' => 8000,
                'estimated_ready_at' => $number === 1 ? '2026-03-09' : '2026-03-11',
                'status' => 'menunggu',
            ]);
        }
        Order::create([
            'owner_id' => $owner->id,
            'order_code' => 'ORD-DASH-DONE',
            'customer_name' => 'Selesai',
            'service_type' => 'Cuci Kering',
            'weight_kg' => 1,
            'price_per_kg' => 8000,
            'total' => 8000,
            'estimated_ready_at' => '2026-03-09',
            'status' => 'selesai',
        ]);
        Order::create([
            'owner_id' => $owner->id,
            'order_code' => 'ORD-DASH-CANCELLED',
            'customer_name' => 'Batal',
            'service_type' => 'Cuci Kering',
            'weight_kg' => 1,
            'price_per_kg' => 8000,
            'total' => 8000,
            'status' => 'dibatalkan',
        ]);

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/orders/dashboard')
            ->assertOk()
            ->assertJsonPath('data.active_count', 12)
            ->assertJsonPath('data.active_total', 96000)
            ->assertJsonPath('data.late_count', 1)
            ->assertJsonPath('data.attention_count', 11)
            ->assertJsonCount(8, 'data.attention_orders')
            ->assertJsonCount(10, 'data.active_orders')
            ->assertJsonPath('data.status_counts.menunggu', 11);
    }

    public function test_owner_report_is_paginated_and_summarized_on_the_server(): void
    {
        $this->travelTo(Carbon::parse('2026-03-10 12:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        Order::create([
            'owner_id' => $owner->id,
            'order_code' => 'ORD-REPORT-PAID',
            'customer_name' => 'Lunas',
            'service_type' => 'Cuci Kering',
            'weight_kg' => 1,
            'price_per_kg' => 20000,
            'total' => 20000,
            'payment_status' => 'lunas',
            'payment_amount' => 20000,
            'status' => 'menunggu',
        ]);
        Order::create([
            'owner_id' => $owner->id,
            'order_code' => 'ORD-REPORT-UNPAID',
            'customer_name' => 'Belum lunas',
            'service_type' => 'Cuci Kering',
            'weight_kg' => 1,
            'price_per_kg' => 5000,
            'total' => 5000,
            'status' => 'menunggu',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/owner/reports?start_date=2026-03-10&end_date=2026-03-10&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.order_total', 25000)
            ->assertJsonPath('meta.summary.paid_total', 20000)
            ->assertJsonPath('meta.summary.unpaid_total', 5000);

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/owner/reports?start_date=2026-03-10&end_date=2026-03-10')
            ->assertForbidden();
    }

    public function test_order_can_contain_multiple_service_items_and_uses_the_longest_estimate(): void
    {
        $this->travelTo(Carbon::parse('2026-03-01 18:00:00', 'UTC'));
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $quickService = Service::create([
            'owner_id' => $owner->id,
            'name' => 'Cuci Kering',
            'price' => 8000,
            'unit' => 'kg',
            'estimated_days' => 2,
        ]);
        $slowService = Service::create([
            'owner_id' => $owner->id,
            'name' => 'Cuci Sepatu',
            'price' => 25000,
            'unit' => 'pasang',
            'estimated_days' => 5,
        ]);

        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Dina',
                'customer_phone' => '08123456789',
                'items' => [
                    ['service_id' => $quickService->id, 'quantity' => 2],
                    ['service_id' => $slowService->id, 'quantity' => 1],
                ],
            ])
            ->assertCreated()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.total', '41000.00')
            ->assertJsonPath('data.estimated_days', 5)
            ->assertJsonPath('data.estimated_ready_at', '2026-03-07')
            ->assertJsonPath('data.status_histories.0.to_status', 'menunggu');

        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('orders', [
            'id' => $created->json('data.id'),
            'total' => '41000.00',
        ]);
    }

    public function test_order_status_transitions_are_restricted_and_logged(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $order = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Ayu',
                'customer_phone' => '08123456789',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 1,
                'price_per_kg' => 8000,
            ])
            ->assertCreated()
            ->json('data');

        $this->patchJson('/api/orders/'.$order['id'], ['status' => 'selesai'])
            ->assertUnprocessable();
        $this->patchJson('/api/orders/'.$order['id'], ['status' => 'diproses'])
            ->assertOk()
            ->assertJsonPath('data.status_histories.1.from_status', 'menunggu')
            ->assertJsonPath('data.status_histories.1.to_status', 'diproses');
        $this->patchJson('/api/orders/'.$order['id'], ['status' => 'menunggu'])
            ->assertUnprocessable();

        $this->patchJson('/api/orders/'.$order['id'], ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.status_histories.2.to_status', 'selesai');
        $this->patchJson('/api/orders/'.$order['id'], ['status' => 'diambil'])
            ->assertOk()
            ->assertJsonPath('data.status_histories.3.to_status', 'diambil');
    }

    public function test_completed_and_cancelled_orders_are_not_considered_late(): void
    {
        $this->travelTo(Carbon::parse('2026-03-10 12:00:00', 'Asia/Jakarta'));
        foreach (['menunggu', 'diproses', 'selesai', 'diambil', 'dibatalkan'] as $status) {
            $order = Order::create([
                'order_code' => 'ORD-'.Str::ulid(),
                'customer_name' => 'Pelanggan',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 1,
                'price_per_kg' => 8000,
                'estimated_ready_at' => '2026-03-09',
                'completed_at' => in_array($status, ['selesai', 'diambil'], true) ? now() : null,
                'total' => 8000,
                'status' => $status,
            ]);

            $this->assertSame(
                in_array($status, ['menunggu', 'diproses'], true),
                $order->is_late,
                "Unexpected lateness for {$status}.",
            );
        }
    }

    public function test_order_customer_details_are_synced_to_the_customer_directory(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        Customer::create([
            'owner_id' => $owner->id,
            'name' => 'Nama sebelumnya',
            'phone_number' => '08123456789',
        ]);

        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Siti Aminah',
                'customer_phone' => '08123456789',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 2,
                'price_per_kg' => 8000,
            ])
            ->assertCreated();

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('customers', [
            'owner_id' => $owner->id,
            'name' => 'Siti Aminah',
            'phone_number' => '628123456789',
        ]);

        $this->patchJson('/api/orders/'.$created->json('data.id'), [
            'customer_name' => 'Siti A.',
        ])->assertOk();

        $this->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Siti A.')
            ->assertJsonPath('data.0.phone_number', '628123456789');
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
                'customer_phone' => '08123456789',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 0,
                'price_per_kg' => 8000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weight_kg');
    }

    public function test_order_phone_is_required_with_an_indonesian_validation_message(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Budi',
                'service_type' => 'Cuci Kering',
                'weight_kg' => 1,
                'price_per_kg' => 8000,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.customer_phone.0', 'Nomor WhatsApp pelanggan wajib diisi.');
    }

    public function test_owner_can_read_orders_but_cannot_create_update_or_cancel_them(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Dina',
                'customer_phone' => '08123456789',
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
            'customer_phone' => '08123456789',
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
                'customer_phone' => '08123456789',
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
                'customer_phone' => '08123456789',
                'service_id' => $otherService->id,
                'quantity' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('service_id');
    }

    public function test_order_estimate_and_late_state_follow_jakarta_calendar_days(): void
    {
        $this->travelTo(Carbon::parse('2026-03-01 18:00:00', 'UTC'));
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $service = Service::create([
            'owner_id' => $owner->id,
            'name' => 'Cuci Reguler',
            'price' => 10000,
            'unit' => 'kg',
            'estimated_days' => 2,
        ]);

        $order = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Ayu',
                'customer_phone' => '08123456789',
                'service_id' => $service->id,
                'quantity' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.estimated_ready_at', '2026-03-04')
            ->assertJsonPath('data.is_late', false)
            ->json('data');

        $this->travelTo(Carbon::parse('2026-03-03 18:00:00', 'UTC'));
        $this->getJson('/api/orders/'.$order['id'])
            ->assertOk()
            ->assertJsonPath('data.is_late', false);

        $this->travelTo(Carbon::parse('2026-03-04 18:00:00', 'UTC'));
        $this->getJson('/api/orders/'.$order['id'])
            ->assertOk()
            ->assertJsonPath('data.is_late', true);
    }

    public function test_completion_notification_is_queued_only_with_customer_consent(): void
    {
        Config::set('services.whatsapp.phone_number_id', '123456789');
        Config::set('services.whatsapp.access_token', 'test-token');
        Config::set('services.whatsapp.completed_template', 'laundry_completed');
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.completed']]], 200),
        ]);

        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Ayu',
                'customer_phone' => '08123456789',
                'customer_whatsapp_opt_in' => true,
                'service_type' => 'Cuci Reguler',
                'weight_kg' => 1,
                'price_per_kg' => 10000,
            ])
            ->assertCreated();

        $this->patchJson('/api/orders/'.$created->json('data.id'), ['status' => 'diproses'])->assertOk();
        $this->patchJson('/api/orders/'.$created->json('data.id'), ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.notifications.0.event', 'completed')
            ->assertJsonPath('data.notifications.0.status', 'sent');

        $this->assertDatabaseHas('order_notifications', [
            'order_id' => $created->json('data.id'),
            'event' => 'completed',
            'status' => 'sent',
        ]);
        $this->patchJson('/api/orders/'.$created->json('data.id'), ['status' => 'diambil'])->assertOk();
        $this->assertDatabaseCount('order_notifications', 1);

        $withoutConsent = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '08123456789',
            'service_type' => 'Cuci Reguler',
            'weight_kg' => 1,
            'price_per_kg' => 10000,
        ])->assertCreated();

        $this->patchJson('/api/orders/'.$withoutConsent->json('data.id'), ['status' => 'diproses'])->assertOk();
        $this->patchJson('/api/orders/'.$withoutConsent->json('data.id'), ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.notifications', []);
        $this->assertDatabaseMissing('order_notifications', [
            'order_id' => $withoutConsent->json('data.id'),
            'event' => 'completed',
        ]);
        Http::assertSentCount(1);
    }

    public function test_overdue_command_creates_only_one_reminder_per_order(): void
    {
        Config::set('services.whatsapp.phone_number_id', null);
        Config::set('services.whatsapp.access_token', null);
        Http::preventStrayRequests();

        $this->travelTo(Carbon::parse('2026-03-01 18:00:00', 'UTC'));
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $service = Service::create([
            'owner_id' => $owner->id,
            'name' => 'Cuci Express',
            'price' => 15000,
            'unit' => 'kg',
            'estimated_days' => 1,
        ]);

        $order = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Ayu',
                'customer_phone' => '08123456789',
                'customer_whatsapp_opt_in' => true,
                'service_id' => $service->id,
                'quantity' => 1,
            ])
            ->assertCreated()
            ->json('data');

        $this->travelTo(Carbon::parse('2026-03-03 18:00:00', 'UTC'));
        Artisan::call('orders:process-reminders');
        Artisan::call('orders:process-reminders');

        $this->assertDatabaseCount('order_notifications', 1);
        $this->assertDatabaseHas('order_notifications', [
            'order_id' => $order['id'],
            'event' => 'late',
            'status' => 'pending',
        ]);
    }

    public function test_whatsapp_client_sends_the_approved_template_parameters(): void
    {
        Config::set('services.whatsapp.phone_number_id', '123456789');
        Config::set('services.whatsapp.access_token', 'test-token');
        Config::set('services.whatsapp.completed_template', 'laundry_completed');
        Config::set('services.whatsapp.language', 'id');
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        $owner = User::factory()->create(['laundry_name' => 'Laundry Ayu']);
        $order = Order::create([
            'owner_id' => $owner->id,
            'order_code' => 'ORD-01JEXAMPLE123456789',
            'customer_name' => 'Ayu',
            'customer_phone' => '628123456789',
            'customer_whatsapp_opt_in' => true,
            'service_type' => 'Cuci Reguler',
            'weight_kg' => 1,
            'price_per_kg' => 10000,
            'total' => 10000,
            'status' => 'selesai',
        ]);
        $notification = $order->notifications()->create([
            'event' => 'completed',
            'status' => 'queued',
        ]);

        $this->assertSame('wamid.test', app(WhatsAppCloudApi::class)->sendTemplate($notification));
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://graph.facebook.com/v22.0/123456789/messages'
            && $request['to'] === '628123456789'
            && $request['template']['name'] === 'laundry_completed'
            && $request['template']['components'][0]['parameters'][3]['text'] === 'Laundry Ayu');
    }
}
