<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createRole(string $slug): Role
    {
        return Role::query()->create(['name' => ucfirst($slug), 'slug' => $slug]);
    }

    private function createUser(string $roleSlug, bool $active = true): User
    {
        $role = $this->createRole($roleSlug);

        /** @var User $user */
        $user = User::factory()->create([
            'password'  => Hash::make('password'),
            'is_active' => $active,
        ]);

        $user->roles()->attach($role);

        return $user;
    }

    // -------------------------------------------------------------------------
    // Login page
    // -------------------------------------------------------------------------

    public function test_login_page_is_accessible_to_guests(): void
    {
        $response = $this->get(route('auth.login'));
        $response->assertStatus(200);
        $response->assertSee('Sign in');
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        $user = $this->createUser('cashier');
        $response = $this->actingAs($user)->get(route('auth.login'));
        $response->assertRedirect(route('dashboard'));
    }

    // -------------------------------------------------------------------------
    // Login submission
    // -------------------------------------------------------------------------

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createUser('cashier');

        $response = $this->post(route('auth.login.submit'), [
            'email'    => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = $this->createUser('cashier');

        $response = $this->post(route('auth.login.submit'), [
            'email'    => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_fails_for_deactivated_account(): void
    {
        $user = $this->createUser('cashier', active: false);

        $response = $this->post(route('auth.login.submit'), [
            'email'    => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_writes_audit_log_on_success(): void
    {
        $user = $this->createUser('cashier');

        $this->post(route('auth.login.submit'), [
            'email'    => $user->email,
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'auth.login',
            'entity_type' => 'user',
            'entity_id'   => $user->id,
        ]);
    }

    public function test_login_writes_audit_log_on_failure(): void
    {
        $user = $this->createUser('cashier');

        $this->post(route('auth.login.submit'), [
            'email'    => $user->email,
            'password' => 'bad-password',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'auth.login_failed',
            'entity_type' => 'user',
        ]);
    }

    // -------------------------------------------------------------------------
    // Logout
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_logout(): void
    {
        $user = $this->createUser('cashier');

        $response = $this->actingAs($user)->post(route('auth.logout'));

        $response->assertRedirect(route('auth.login'));
        $this->assertGuest();
    }

    public function test_logout_writes_audit_log(): void
    {
        $user = $this->createUser('cashier');

        $this->actingAs($user)->post(route('auth.logout'));

        $this->assertDatabaseHas('audit_logs', [
            'action'      => 'auth.logout',
            'entity_type' => 'user',
            'entity_id'   => $user->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // Route protection — unauthenticated
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_is_redirected_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('auth.login'));
    }

    public function test_unauthenticated_user_is_redirected_from_pos(): void
    {
        $response = $this->get(route('pos.index'));
        $response->assertRedirect(route('auth.login'));
    }

    // -------------------------------------------------------------------------
    // Role-based access control
    // -------------------------------------------------------------------------

    public function test_cashier_can_access_pos(): void
    {
        $user = $this->createUser('cashier');
        $response = $this->actingAs($user)->get(route('pos.index'));
        $response->assertStatus(200);
    }

    public function test_cashier_cannot_access_products(): void
    {
        $user = $this->createUser('cashier');
        $response = $this->actingAs($user)->get(route('products.index'));
        $response->assertStatus(302); // redirected back
    }

    public function test_cashier_can_use_pos_product_lookup_endpoints(): void
    {
        $user = $this->createUser('cashier');

        Product::query()->create([
            'sku' => 'HW-TEST-00001',
            'name' => 'Lookup Test Product',
            'product_type' => 'simple',
            'base_unit' => 'piece',
            'sale_unit' => 'piece',
            'base_price' => 100,
            'cost_price' => 80,
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->getJson(route('products.search', ['q' => 'Lookup']));

        $response->assertOk();
        $response->assertJsonFragment(['sku' => 'HW-TEST-00001']);
    }

    public function test_manager_can_access_products(): void
    {
        $user = $this->createUser('manager');
        $response = $this->actingAs($user)->get(route('products.index'));
        $response->assertStatus(200);
    }

    public function test_manager_cannot_access_users(): void
    {
        $user = $this->createUser('manager');
        $response = $this->actingAs($user)->get(route('users.index'));
        $response->assertStatus(302);
    }

    public function test_admin_can_access_users(): void
    {
        $user = $this->createUser('admin');
        $response = $this->actingAs($user)->get(route('users.index'));
        $response->assertStatus(200);
    }

    public function test_permission_denial_is_audit_logged(): void
    {
        $user = $this->createUser('cashier');

        $this->actingAs($user)->get(route('users.index'));

        $this->assertDatabaseHas('audit_logs', [
            'action'  => 'auth.permission_denied',
            'actor_id' => $user->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // User model helpers
    // -------------------------------------------------------------------------

    public function test_has_role_returns_true_for_assigned_role(): void
    {
        $user = $this->createUser('manager');
        $user->load('roles');
        $this->assertTrue($user->hasRole('manager'));
    }

    public function test_has_role_returns_false_for_unassigned_role(): void
    {
        $user = $this->createUser('cashier');
        $user->load('roles');
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_has_any_role_returns_true_when_one_matches(): void
    {
        $user = $this->createUser('manager');
        $user->load('roles');
        $this->assertTrue($user->hasAnyRole(['admin', 'manager']));
    }

    public function test_primary_role_returns_slug(): void
    {
        $user = $this->createUser('cashier');
        $user->load('roles');
        $this->assertSame('cashier', $user->primaryRole());
    }
}
