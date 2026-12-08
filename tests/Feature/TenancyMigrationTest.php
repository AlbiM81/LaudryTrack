<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenancyMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_business_data_and_cashiers_are_assigned_to_the_legacy_owner(): void
    {
        $migration = require database_path('migrations/2026_12_10_090000_add_owner_tenancy_to_business_data.php');
        $indexes = require database_path('migrations/2026_12_10_100000_add_order_listing_indexes.php');
        $indexes->down();
        $migration->down();

        $owner = User::factory()->create(['username' => 'pemilik']);
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['username' => 'kasir-lama']);

        $now = now();
        $customerId = DB::table('customers')->insertGetId([
            'name' => 'Pelanggan Lama',
            'phone_number' => '08123456789',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serviceId = DB::table('services')->insertGetId([
            'name' => 'Cuci Lama',
            'price' => 8000,
            'unit' => 'kg',
            'estimated_days' => 2,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'order_code' => 'ORD-LEGACY',
            'customer_name' => 'Pelanggan Lama',
            'service_type' => 'Cuci Lama',
            'weight_kg' => 1,
            'price_per_kg' => 8000,
            'total' => 8000,
            'service_id' => $serviceId,
            'quantity' => 1,
            'unit' => 'kg',
            'unit_price' => 8000,
            'estimated_days' => 2,
            'status' => 'menunggu',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migration->up();
        $indexes->up();

        $this->assertDatabaseHas('customers', ['id' => $customerId, 'owner_id' => $owner->id]);
        $this->assertDatabaseHas('services', ['id' => $serviceId, 'owner_id' => $owner->id]);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'owner_id' => $owner->id]);
        $this->assertDatabaseHas('users', ['id' => $cashier->id, 'owner_id' => $owner->id]);
    }

    public function test_migration_refuses_legacy_data_without_the_named_owner_before_changing_schema(): void
    {
        $migration = require database_path('migrations/2026_12_10_090000_add_owner_tenancy_to_business_data.php');
        $indexes = require database_path('migrations/2026_12_10_100000_add_order_listing_indexes.php');
        $indexes->down();
        $migration->down();

        DB::table('customers')->insert([
            'name' => 'Pelanggan Lama',
            'phone_number' => '08123456789',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $migration->up();
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Cannot assign existing laundry data: owner username "pemilik" was not found.',
                $exception->getMessage(),
            );
        }

        $this->assertFalse(Schema::hasColumn('customers', 'owner_id'));
    }
}
