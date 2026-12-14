<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $permissionDefinitions = [
                'manage_organisations' => 'Manage organisations',
                'manage_agencies' => 'Manage agencies',
                'manage_agency_users' => 'Manage agency users',
                'manage_drivers' => 'Manage drivers',
                'review_applications' => 'Review applications',
                'manage_collections' => 'Record and review daily collections',
                'view_own_profile' => 'View own driver profile',
                'submit_own_payment' => 'Submit own daily payment',
                'view_own_payment_history' => 'View own payment history',
            ];

            $permissions = collect($permissionDefinitions)->mapWithKeys(
                fn (string $name, string $code): array => [
                    $code => Permission::query()->updateOrCreate(['code' => $code], ['name' => $name]),
                ],
            );

            $roleDefinitions = [
                'superadmin' => [
                    'name' => 'Superadmin / Organisation Management',
                    'permissions' => array_keys($permissionDefinitions),
                ],
                'agent-admin-owner' => [
                    'name' => 'Agent Admin / Owner',
                    'permissions' => ['manage_agency_users', 'manage_drivers', 'manage_collections'],
                ],
                'agent-manager' => [
                    'name' => 'Manager',
                    'permissions' => ['manage_drivers'],
                ],
                'collection-agent' => [
                    'name' => 'Collection Agent',
                    'permissions' => ['manage_collections'],
                ],
                'driver' => [
                    'name' => 'Driver',
                    'permissions' => ['view_own_profile', 'submit_own_payment', 'view_own_payment_history'],
                ],
            ];

            foreach ($roleDefinitions as $slug => $definition) {
                $role = Role::query()->updateOrCreate(
                    ['organisation_id' => null, 'slug' => $slug],
                    ['name' => $definition['name'], 'is_system' => true],
                );

                $role->permissions()->sync($permissions->only($definition['permissions'])->pluck('id'));
            }
        });
    }
}
