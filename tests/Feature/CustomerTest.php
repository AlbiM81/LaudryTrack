<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_management_page_renders(): void
    {
        $staff = User::factory()->create();
        $staff->syncRoles(['KASIR']);

        $this->actingAs($staff)
            ->get('/customers')
            ->assertOk()
            ->assertSee('data-customers-page', false)
            ->assertSee('Data Pelanggan')
            ->assertSee('data-customer-form', false)
            ->assertSee('data-customer-row-template', false)
            ->assertSee('data-customers-cashier-nav', false)
            ->assertSee('data-customers-owner-nav', false)
            ->assertSee('Pembayaran')
            ->assertSee(route('customers.page'), false)
            ->assertSee(route('owner.reports'), false)
            ->assertDontSee('Laporan belum tersedia');
    }

    public function test_staff_can_manage_customers(): void
    {
        $owner = $this->createOwner();
        $staff = User::factory()->create(['owner_id' => $owner->id]);

        $created = $this->actingAs($staff, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Siti Aminah',
                'phone_number' => '+628123456789',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Siti Aminah')
            ->assertJsonPath('data.phone_number', '+628123456789');

        $customerId = $created->json('data.id');

        $this->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customerId);

        $this->getJson('/api/customers/'.$customerId)
            ->assertOk()
            ->assertJsonPath('data.name', 'Siti Aminah');

        $this->patchJson('/api/customers/'.$customerId, [
            'name' => 'Siti A.',
            'phone_number' => '08123456789',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Siti A.')
            ->assertJsonPath('data.phone_number', '08123456789');

        $this->deleteJson('/api/customers/'.$customerId)
            ->assertOk()
            ->assertJsonPath('message', 'Pelanggan berhasil dihapus.');

        $this->assertDatabaseMissing('customers', ['id' => $customerId]);
    }

    public function test_owner_can_view_but_cannot_manage_customers(): void
    {
        $owner = $this->createOwner();
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $customer = $this->actingAs($cashier, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Siti Aminah',
                'phone_number' => '08123456789',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer['id']);
        $this->getJson('/api/customers/'.$customer['id'])->assertOk();
        $this->postJson('/api/customers', [
            'name' => 'Pelanggan Baru',
            'phone_number' => '08123456780',
        ])->assertForbidden();
        $this->patchJson('/api/customers/'.$customer['id'], ['name' => 'Diubah'])->assertForbidden();
        $this->deleteJson('/api/customers/'.$customer['id'])->assertForbidden();

        $this->assertDatabaseHas('customers', [
            'id' => $customer['id'],
            'name' => 'Siti Aminah',
            'owner_id' => $owner->id,
        ]);
    }

    public function test_customer_creation_requires_a_name_and_phone_number(): void
    {
        $owner = $this->createOwner();
        $staff = User::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/customers', [
                'name' => '',
                'phone_number' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone_number']);
    }

    public function test_customer_endpoints_require_staff_authentication(): void
    {
        $this->getJson('/api/customers')->assertUnauthorized();

        $userWithoutStaffRole = User::factory()->create();
        $userWithoutStaffRole->syncRoles([]);

        $this->actingAs($userWithoutStaffRole, 'sanctum')
            ->getJson('/api/customers')
            ->assertForbidden();
    }

    public function test_customer_endpoints_return_not_found_for_unknown_customers(): void
    {
        $owner = $this->createOwner();
        $staff = User::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/customers/999999')
            ->assertNotFound();

        $this->assertSame(0, Customer::count());
    }

    public function test_customers_are_isolated_between_owners(): void
    {
        $firstOwner = $this->createOwner();
        $secondOwner = $this->createOwner();
        $firstCashier = User::factory()->create(['owner_id' => $firstOwner->id]);
        $secondCashier = User::factory()->create(['owner_id' => $secondOwner->id]);

        $customer = $this->actingAs($firstCashier, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Pelanggan Pertama',
                'phone_number' => '08123456789',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($secondCashier, 'sanctum')
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/customers/'.$customer['id'])->assertNotFound();
        $this->patchJson('/api/customers/'.$customer['id'], ['name' => 'Diubah'])->assertNotFound();
        $this->deleteJson('/api/customers/'.$customer['id'])->assertNotFound();

        $this->assertDatabaseHas('customers', [
            'id' => $customer['id'],
            'name' => 'Pelanggan Pertama',
            'owner_id' => $firstOwner->id,
        ]);
    }

    private function createOwner(): User
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['PEMILIK']);

        return $owner;
    }
}
