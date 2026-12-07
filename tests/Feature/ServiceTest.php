<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_update_list_and_delete_services(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $payload = [
            'name' => 'Cuci Kering',
            'price' => 8000,
            'unit' => 'kg',
            'estimated_days' => 3,
        ];

        $created = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/services', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Cuci Kering')
            ->assertJsonPath('data.price', '8000.00')
            ->assertJsonPath('data.unit', 'kg')
            ->assertJsonPath('data.estimated_days', 3);

        $serviceId = $created->json('data.id');
        $this->getJson('/api/services')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $serviceId);

        $this->patchJson('/api/services/'.$serviceId, [
            'name' => 'Cuci Setrika',
            'price' => 10000,
            'unit' => 'kg',
            'estimated_days' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Cuci Setrika')
            ->assertJsonPath('data.price', '10000.00')
            ->assertJsonPath('data.estimated_days', 2);

        $this->deleteJson('/api/services/'.$serviceId)
            ->assertOk()
            ->assertJsonPath('message', 'Layanan berhasil dihapus.');
        $this->assertDatabaseMissing('services', ['id' => $serviceId]);
    }

    public function test_only_owners_can_manage_services_while_cashiers_can_list_them(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $service = Service::create([
            'owner_id' => $owner->id,
            'name' => 'Cuci Sepatu',
            'price' => 25000,
            'unit' => 'pasang',
            'estimated_days' => 4,
        ]);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/services')
            ->assertOk()
            ->assertJsonPath('data.0.id', $service->id);

        $this->postJson('/api/services', [
            'name' => 'Cuci Tas',
            'price' => 30000,
            'unit' => 'pcs',
            'estimated_days' => 5,
        ])->assertForbidden();

        $this->patchJson('/api/services/'.$service->id, ['price' => 20000])->assertForbidden();
        $this->deleteJson('/api/services/'.$service->id)->assertForbidden();

        $userWithoutStaffRole = User::factory()->create();
        $userWithoutStaffRole->syncRoles([]);
        $this->actingAs($userWithoutStaffRole, 'sanctum')
            ->getJson('/api/services')
            ->assertForbidden();
    }

    public function test_orders_use_service_pricing_and_keep_historical_snapshots(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $service = Service::create([
            'owner_id' => $owner->id,
            'name' => 'Cuci Sepatu',
            'price' => 25000,
            'unit' => 'pasang',
            'estimated_days' => 4,
        ]);

        $created = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/orders', [
                'customer_name' => 'Dina',
                'customer_phone' => '08123456789',
                'service_id' => $service->id,
                'quantity' => 2,
                'unit_price' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.service_type', 'Cuci Sepatu')
            ->assertJsonPath('data.quantity', '2.00')
            ->assertJsonPath('data.unit', 'pasang')
            ->assertJsonPath('data.unit_price', '25000.00')
            ->assertJsonPath('data.estimated_days', 4)
            ->assertJsonPath('data.total', '50000.00');

        $orderId = $created->json('data.id');
        $service->update([
            'name' => 'Cuci Sepatu Premium',
            'price' => 30000,
            'unit' => 'pasang',
            'estimated_days' => 2,
        ]);

        $this->getJson('/api/orders/'.$orderId)
            ->assertOk()
            ->assertJsonPath('data.service_type', 'Cuci Sepatu')
            ->assertJsonPath('data.unit_price', '25000.00')
            ->assertJsonPath('data.total', '50000.00');

        $this->patchJson('/api/orders/'.$orderId, [
            'service_id' => $service->id,
            'quantity' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('data.service_type', 'Cuci Sepatu Premium')
            ->assertJsonPath('data.unit_price', '30000.00')
            ->assertJsonPath('data.estimated_days', 2)
            ->assertJsonPath('data.total', '90000.00');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/services/'.$service->id)
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'service_id' => null,
            'service_type' => 'Cuci Sepatu Premium',
            'unit' => 'pasang',
            'unit_price' => '30000.00',
        ]);
    }

    public function test_service_fields_are_validated_and_public_access_is_denied(): void
    {
        $this->getJson('/api/services')->assertUnauthorized();

        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/services', [
                'name' => '',
                'price' => -1,
                'unit' => '',
                'estimated_days' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'unit', 'estimated_days']);
    }

    public function test_service_names_and_access_are_scoped_to_each_owner(): void
    {
        $firstOwner = User::factory()->create();
        $firstOwner->syncRoles(['PEMILIK']);
        $secondOwner = User::factory()->create();
        $secondOwner->syncRoles(['PEMILIK']);
        $firstPayload = [
            'name' => 'Cuci Reguler',
            'price' => 10000,
            'unit' => 'kg',
            'estimated_days' => 2,
        ];

        $firstService = $this->actingAs($firstOwner, 'sanctum')
            ->postJson('/api/services', $firstPayload)
            ->assertCreated()
            ->json('data');

        $secondService = $this->actingAs($secondOwner, 'sanctum')
            ->postJson('/api/services', $firstPayload)
            ->assertCreated()
            ->json('data');

        $this->assertNotSame($firstService['id'], $secondService['id']);
        $this->getJson('/api/services')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $secondService['id']);

        $this->patchJson('/api/services/'.$firstService['id'], ['price' => 5000])->assertNotFound();
        $this->deleteJson('/api/services/'.$firstService['id'])->assertNotFound();
    }
}
