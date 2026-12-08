<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_view_their_profile_and_logout(): void
    {
        User::factory()->create([
            'username' => 'pemilik',
            'password' => 'secret-password',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'username' => 'pemilik',
            'password' => 'secret-password',
        ]);

        $login->assertOk()
            ->assertJsonPath('user.username', 'pemilik')
            ->assertJsonPath('user.roles.0', 'KASIR')
            ->assertJsonMissingPath('user.password');

        $token = $login->json('token');
        $this->assertIsString($token);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.username', 'pemilik');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);

        Auth::forgetGuards();
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_gates_allow_only_the_configured_roles(): void
    {
        $owner = User::factory()->create([
            'username' => 'pemilik',
        ]);
        $owner->syncRoles(['PEMILIK']);

        $cashier = User::factory()->create([
            'username' => 'kasir',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/owner/check')
            ->assertOk();

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/owner/check')
            ->assertForbidden();

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/staff/check')
            ->assertOk();
    }

    public function test_web_login_creates_a_session_and_owner_pages_are_server_protected(): void
    {
        $owner = User::factory()->create([
            'username' => 'web-owner',
            'password' => 'secret-password',
        ]);
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $owner->id]);
        $cashier->syncRoles(['KASIR']);

        $this->postJson('/session/login', [
            'username' => 'web-owner',
            'password' => 'secret-password',
        ])->assertOk()
            ->assertJsonPath('user.roles.0', 'PEMILIK');

        $this->get('/owner-reports')->assertOk();
        $this->get('/owner-dashboard')->assertOk();
        $this->get('/dashboard')->assertForbidden();
        $this->postJson('/session/logout')->assertOk();
        $this->get('/owner-reports')->assertRedirect('/login');

        $this->actingAs($cashier)
            ->get('/owner-reports')
            ->assertForbidden();
        $this->actingAs($cashier)
            ->get('/owner-users')
            ->assertForbidden();
        $this->actingAs($cashier)
            ->get('/owner-dashboard')
            ->assertForbidden();
        $this->actingAs($cashier)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_authenticated_owner_profile_includes_the_laundry_name(): void
    {
        $owner = User::factory()->create(['laundry_name' => 'Laundry Melati']);
        $owner->syncRoles(['PEMILIK']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.laundry_name', 'Laundry Melati');
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'username' => 'kasir',
            'password' => 'correct-password',
        ]);

        $this->postJson('/api/auth/login', [
            'username' => 'kasir',
            'password' => 'incorrect-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('username');
    }

    public function test_owner_can_manage_cashier_accounts_and_disable_access(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create([
            'username' => 'kasir-awal',
            'email' => 'kasir-awal@example.com',
            'owner_id' => $owner->id,
        ]);
        $token = $cashier->createToken('test-token')->plainTextToken;

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/owner/cashiers', [
                'name' => 'Kasir Baru',
                'username' => 'kasir-baru',
                'email' => 'kasir-baru@example.com',
                'password' => 'strong-password',
                'password_confirmation' => 'strong-password',
            ])
            ->assertCreated()
            ->assertJsonPath('data.username', 'kasir-baru')
            ->assertJsonPath('data.is_active', true);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/owner/cashiers')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($owner, 'sanctum')
            ->patchJson('/api/owner/cashiers/'.$cashier->id, [
                'name' => 'Kasir Diperbarui',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kasir Diperbarui');

        $this->actingAs($owner, 'sanctum')
            ->patchJson('/api/owner/cashiers/'.$cashier->id, [
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/owner/cashiers/'.$cashier->id)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $token),
        ]);

        $this->postJson('/api/auth/login', [
            'username' => 'kasir-awal',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('username');
    }

    public function test_only_owners_can_manage_cashier_accounts(): void
    {
        $cashier = User::factory()->create(['username' => 'kasir']);

        $this->actingAs($cashier, 'sanctum')
            ->getJson('/api/owner/cashiers')
            ->assertForbidden();
    }

    public function test_owner_can_reactivate_a_disabled_cashier_account(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $owner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create([
            'username' => 'kasir-nonaktif',
            'is_active' => false,
            'owner_id' => $owner->id,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->patchJson('/api/owner/cashiers/'.$cashier->id, [
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'is_active' => true,
        ]);
    }

    public function test_database_seeder_creates_owner_and_cashier_accounts(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', [
            'username' => 'pemilik',
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'kasir',
        ]);
        $this->assertTrue(User::where('username', 'pemilik')->firstOrFail()->hasRole('PEMILIK'));
        $this->assertTrue(User::where('username', 'kasir')->firstOrFail()->hasRole('KASIR'));
        $this->assertSame(
            User::where('username', 'pemilik')->value('id'),
            User::where('username', 'kasir')->value('owner_id'),
        );
    }

    public function test_owner_can_only_list_and_manage_their_own_cashiers(): void
    {
        $firstOwner = User::factory()->create();
        $firstOwner->syncRoles(['PEMILIK']);
        $secondOwner = User::factory()->create();
        $secondOwner->syncRoles(['PEMILIK']);
        $cashier = User::factory()->create(['owner_id' => $firstOwner->id]);

        $this->actingAs($firstOwner, 'sanctum')
            ->getJson('/api/owner/cashiers')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($secondOwner, 'sanctum')
            ->getJson('/api/owner/cashiers')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/owner/cashiers/'.$cashier->id)->assertNotFound();
        $this->patchJson('/api/owner/cashiers/'.$cashier->id, ['name' => 'Diubah'])->assertNotFound();
        $this->deleteJson('/api/owner/cashiers/'.$cashier->id)->assertNotFound();
    }

    public function test_public_registration_creates_an_owner_account(): void
    {
        $this->post('/register', [
            'name' => 'Pemilik Baru',
            'laundry_name' => 'Laundry Baru',
            'phone_number' => '+62 812 3456 7890',
            'username' => 'pemilik-baru',
            'email' => 'baru@example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])->assertRedirect(route('login'));

        $user = User::where('username', 'pemilik-baru')->firstOrFail();

        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('Laundry Baru', $user->laundry_name);
        $this->assertSame('+62 812 3456 7890', $user->phone_number);
        $this->assertTrue($user->hasRole('PEMILIK'));
        $this->assertTrue(Hash::check('strong-password', $user->password));
    }

    public function test_password_reset_link_is_sent_to_the_account_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_owner_can_reset_password_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-strong-password', $user->fresh()->password));
    }

    public function test_registration_and_password_reset_forms_render(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar Pemilik')
            ->assertSee('name="laundry_name"', false)
            ->assertSee('name="phone_number"', false)
            ->assertSee('data-password-toggle', false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?');

        $this->get(route('password.reset', [
            'token' => 'sample-token',
            'email' => 'owner@example.com',
        ]))
            ->assertOk()
            ->assertSee('Buat kata sandi baru');
    }
}
