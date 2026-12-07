<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $ownerId = DB::table('users')->where('username', 'pemilik')->value('id');
        $cashierRoleId = DB::table('roles')
            ->where('name', 'KASIR')
            ->where('guard_name', 'web')
            ->value('id');
        $ownerRoleId = DB::table('roles')
            ->where('name', 'PEMILIK')
            ->where('guard_name', 'web')
            ->value('id');

        $cashierUsers = DB::table('model_has_roles')
            ->select('model_id')
            ->where('model_type', 'App\\Models\\User')
            ->where('role_id', $cashierRoleId);

        if ($ownerRoleId !== null) {
            $cashierUsers->whereNotIn('model_id', DB::table('model_has_roles')
                ->select('model_id')
                ->where('model_type', 'App\\Models\\User')
                ->where('role_id', $ownerRoleId));
        }

        if ($ownerId === null) {
            $hasLegacyData = DB::table('customers')->exists()
                || DB::table('services')->exists()
                || DB::table('orders')->exists()
                || $cashierUsers->exists();

            if ($hasLegacyData) {
                throw new RuntimeException(
                    'Cannot assign existing laundry data: owner username "pemilik" was not found.'
                );
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('owner_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('owner_id');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['owner_id', 'name']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('owner_id');
        });

        if ($ownerId === null) {
            return;
        }

        DB::table('customers')->whereNull('owner_id')->update(['owner_id' => $ownerId]);
        DB::table('services')->whereNull('owner_id')->update(['owner_id' => $ownerId]);
        DB::table('orders')->whereNull('owner_id')->update(['owner_id' => $ownerId]);
        DB::table('users')
            ->whereIn('id', $cashierUsers)
            ->whereNull('owner_id')
            ->update(['owner_id' => $ownerId]);
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropUnique(['owner_id', 'name']);
            $table->unique('name');
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['owner_id']);
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['owner_id']);
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['owner_id']);
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
