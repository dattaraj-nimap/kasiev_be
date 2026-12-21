<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesAndPermissionsSeeder extends Seeder
{
    public const MODULES = [
        ['key' => 'agents', 'label' => 'Agent applications', 'menu' => 'Commercial'],
        ['key' => 'vehicles', 'label' => 'Vehicle inventory', 'menu' => 'Commercial'],
        ['key' => 'quotes', 'label' => 'Quotations', 'menu' => 'Commercial'],
        ['key' => 'sales', 'label' => 'Sales orders', 'menu' => 'Commercial'],
        ['key' => 'invoices', 'label' => 'Invoices', 'menu' => 'Commercial'],
        ['key' => 'drivers', 'label' => 'Drivers and verification', 'menu' => 'Leasing'],
        ['key' => 'agreements', 'label' => 'Lease agreements', 'menu' => 'Leasing'],
        ['key' => 'handovers', 'label' => 'Vehicle handovers', 'menu' => 'Leasing'],
        ['key' => 'clearance', 'label' => 'Clearance and ownership', 'menu' => 'Leasing'],
        ['key' => 'contracts', 'label' => 'ENERSCI–Agent contracts', 'menu' => 'Leasing'],
        ['key' => 'installments', 'label' => 'Instalment schedule', 'menu' => 'Finance'],
        ['key' => 'payments', 'label' => 'Payments and receipts', 'menu' => 'Finance'],
        ['key' => 'reconciliation', 'label' => 'Reconciliation', 'menu' => 'Finance'],
        ['key' => 'arrears', 'label' => 'Arrears and recovery', 'menu' => 'Finance'],
        ['key' => 'support', 'label' => 'Support tickets', 'menu' => 'Administration'],
        ['key' => 'users', 'label' => 'Users', 'menu' => 'Administration'],
        ['key' => 'audit', 'label' => 'Audit trail', 'menu' => 'Administration'],
    ];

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
                'view_agency_payment_history' => 'View agency payment history',
            ];

            $actionLabels = [
                'read' => 'View',
                'write' => 'Create and edit',
                'approve' => 'Approve',
                'export' => 'Export',
            ];

            foreach (self::MODULES as $module) {
                foreach ($actionLabels as $action => $actionLabel) {
                    if ($module['key'] === 'audit' && in_array($action, ['write', 'approve'], true)) {
                        continue;
                    }
                    $permissionDefinitions[$module['key'].'.'.$action] = $actionLabel.' '.$module['label'];
                }
            }

            $permissions = collect($permissionDefinitions)->mapWithKeys(
                fn (string $name, string $code): array => [
                    $code => Permission::query()->updateOrCreate(['code' => $code], ['name' => $name]),
                ],
            );

            $allModuleCodes = array_values(array_filter(
                array_keys($permissionDefinitions),
                fn (string $code): bool => str_contains($code, '.'),
            ));

            $expand = static function (array $read, array $write): array {
                $codes = [];
                foreach ($read as $mod) {
                    $codes[] = $mod.'.read';
                    $codes[] = $mod.'.export';
                }
                foreach ($write as $mod) {
                    if ($mod === 'audit') {
                        continue;
                    }
                    $codes[] = $mod.'.read';
                    $codes[] = $mod.'.write';
                    $codes[] = $mod.'.approve';
                }

                return array_values(array_unique($codes));
            };

            $roleDefinitions = [
                'superadmin' => [
                    'name' => 'Superadmin / Organisation Management',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => array_keys($permissionDefinitions),
                ],
                'management' => [
                    'name' => 'ENERSCI Management',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => $expand(
                        ['agents', 'vehicles', 'quotes', 'sales', 'invoices', 'drivers', 'agreements', 'payments', 'reconciliation', 'arrears'],
                        [],
                    ),
                ],
                'sales-officer' => [
                    'name' => 'Sales Officer',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => array_merge(
                        ['manage_agencies'],
                        $expand(['agents', 'vehicles', 'quotes', 'sales', 'invoices'], ['agents', 'vehicles', 'quotes', 'sales', 'invoices']),
                    ),
                ],
                'verification-officer' => [
                    'name' => 'Verification Officer',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => array_merge(
                        ['review_applications', 'manage_drivers'],
                        $expand(['agents', 'drivers', 'agreements', 'clearance', 'contracts'], ['agents', 'drivers', 'clearance']),
                    ),
                ],
                'finance-officer' => [
                    'name' => 'Finance Officer',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => array_merge(
                        ['manage_collections'],
                        $expand(['installments', 'payments', 'reconciliation', 'arrears', 'sales', 'invoices'], ['payments', 'reconciliation', 'arrears']),
                    ),
                ],
                'fleet-supervisor' => [
                    'name' => 'Fleet Supervisor',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => $expand(['vehicles', 'handovers'], ['vehicles', 'handovers']),
                ],
                'support-officer' => [
                    'name' => 'Support Officer',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => $expand(['support', 'drivers'], ['support']),
                ],
                'auditor' => [
                    'name' => 'Auditor',
                    'description' => 'Organisation records in authorised modules',
                    'permissions' => $expand(['audit', 'sales', 'invoices', 'payments', 'reconciliation', 'agreements'], []),
                ],
                'agent-admin-owner' => [
                    'name' => 'Agent Admin / Owner',
                    'description' => 'Own agency records only',
                    'permissions' => array_merge(
                        ['manage_agency_users', 'manage_drivers', 'manage_collections', 'view_agency_payment_history'],
                        $expand(['drivers', 'agreements', 'handovers', 'clearance', 'installments', 'payments', 'reconciliation', 'arrears', 'support', 'users'], ['drivers', 'agreements', 'handovers', 'clearance', 'payments', 'reconciliation', 'arrears', 'support', 'users']),
                    ),
                ],
                'agent-manager' => [
                    'name' => 'Manager',
                    'description' => 'Own agency records only',
                    'permissions' => array_merge(
                        ['manage_drivers', 'view_agency_payment_history'],
                        $expand(['drivers', 'agreements', 'handovers', 'clearance', 'installments', 'payments', 'arrears', 'support'], ['drivers', 'agreements', 'handovers', 'clearance']),
                    ),
                ],
                'collection-agent' => [
                    'name' => 'Collection Agent',
                    'description' => 'Own agency records only',
                    'permissions' => array_merge(
                        ['manage_collections', 'view_agency_payment_history'],
                        $expand(['installments', 'payments', 'reconciliation', 'arrears', 'support'], ['payments', 'arrears', 'support']),
                    ),
                ],
                'driver' => [
                    'name' => 'Driver',
                    'description' => 'Own records only',
                    'permissions' => array_merge(
                        ['view_own_profile', 'submit_own_payment', 'view_own_payment_history'],
                        $expand(['agreements', 'installments', 'payments', 'support'], ['payments', 'support']),
                    ),
                ],
            ];

            foreach ($roleDefinitions as $slug => $definition) {
                $role = Role::query()->updateOrCreate(
                    ['organisation_id' => null, 'slug' => $slug],
                    [
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'is_system' => true,
                    ],
                );

                $targetIds = $permissions->only($definition['permissions'])->pluck('id');
                if ($slug === 'superadmin') {
                    $targetIds = $permissions->only(array_unique(array_merge($definition['permissions'], $allModuleCodes)))->pluck('id');
                }
                $role->permissions()->sync($targetIds);
            }
        });
    }
}
