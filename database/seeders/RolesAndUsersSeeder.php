<?php

namespace Database\Seeders;

use App\Domain\Kernel\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the three core roles and demo users for each role.
 *
 * Demo credentials (development / UAT only — never use in production):
 *   admin@measurepos.test   / password
 *   manager@measurepos.test / password
 *   cashier@measurepos.test / password
 */
class RolesAndUsersSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Upsert roles.
        $roles = [];

        foreach ($this->roleDefinitions() as $def) {
            $roles[$def['slug']] = Role::query()->updateOrCreate(
                ['slug' => $def['slug']],
                ['name' => $def['name'], 'description' => $def['description']],
            );
        }

        // 2. Upsert demo users and assign roles.
        foreach ($this->demoUsers() as $def) {
            $user = User::query()->updateOrCreate(
                ['email' => $def['email']],
                [
                    'name'      => $def['name'],
                    'password'  => Hash::make($def['password']),
                    'is_active' => true,
                ],
            );

            // Sync role (replace any existing role assignment).
            $user->roles()->sync([$roles[$def['role']]->id]);
        }
    }

    // -------------------------------------------------------------------------

    /** @return array<int, array{slug: string, name: string, description: string}> */
    private function roleDefinitions(): array
    {
        return [
            [
                'slug'        => RoleSlug::Admin->value,
                'name'        => 'Admin',
                'description' => 'Full system access including user management and system settings.',
            ],
            [
                'slug'        => RoleSlug::Manager->value,
                'name'        => 'Manager',
                'description' => 'POS, products, purchases, inventory, and reports. No user management.',
            ],
            [
                'slug'        => RoleSlug::Cashier->value,
                'name'        => 'Cashier',
                'description' => 'POS operations and stock visibility only.',
            ],
        ];
    }

    /** @return array<int, array{name: string, email: string, password: string, role: string}> */
    private function demoUsers(): array
    {
        return [
            [
                'name'     => 'Admin User',
                'email'    => 'admin@measurepos.test',
                'password' => 'password',
                'role'     => RoleSlug::Admin->value,
            ],
            [
                'name'     => 'Manager User',
                'email'    => 'manager@measurepos.test',
                'password' => 'password',
                'role'     => RoleSlug::Manager->value,
            ],
            [
                'name'     => 'Cashier User',
                'email'    => 'cashier@measurepos.test',
                'password' => 'password',
                'role'     => RoleSlug::Cashier->value,
            ],
        ];
    }
}
