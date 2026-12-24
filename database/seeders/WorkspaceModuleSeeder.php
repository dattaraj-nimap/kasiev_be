<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\WorkspaceModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkspaceModuleSeeder extends Seeder
{
    /** @var list<array<string, mixed>> */
    public const DEFAULT_MODULES = [
        ['key' => 'agency-payment-history', 'label' => 'Payment History', 'menu' => 'Finance', 'menu_sort_order' => 30, 'sort_order' => 25, 'href' => 'modules/payments/history.php', 'icon' => '◷', 'required_permission' => 'view_agency_payment_history', 'supports_write' => false, 'supports_approve' => false, 'supports_export' => false],
        ['key' => 'agents', 'label' => 'Agent applications', 'menu' => 'Commercial', 'menu_sort_order' => 10, 'sort_order' => 10, 'href' => 'modules/agents/list.php', 'icon' => '◎'],
        ['key' => 'vehicles', 'label' => 'Vehicle inventory', 'menu' => 'Commercial', 'menu_sort_order' => 10, 'sort_order' => 20, 'href' => 'modules/vehicles/list.php', 'icon' => '◈'],
        ['key' => 'quotes', 'label' => 'Quotations', 'menu' => 'Commercial', 'menu_sort_order' => 10, 'sort_order' => 30, 'href' => 'modules/quotes/list.php', 'icon' => '▤', 'required_permission' => 'quotes.read', 'supports_write' => false, 'supports_approve' => true, 'supports_export' => false],
        ['key' => 'sales', 'label' => 'Sales orders', 'menu' => 'Commercial', 'menu_sort_order' => 10, 'sort_order' => 40, 'href' => 'modules/sales/list.php', 'icon' => '▣'],
        ['key' => 'invoices', 'label' => 'Invoices', 'menu' => 'Commercial', 'menu_sort_order' => 10, 'sort_order' => 50, 'href' => 'modules/invoices/list.php', 'icon' => '◩'],
        ['key' => 'drivers', 'label' => 'Drivers and verification', 'menu' => 'Leasing', 'menu_sort_order' => 20, 'sort_order' => 10, 'href' => 'modules/drivers/list.php', 'icon' => '♙'],
        ['key' => 'agreements', 'label' => 'Lease agreements', 'menu' => 'Leasing', 'menu_sort_order' => 20, 'sort_order' => 20, 'href' => 'modules/agreements/list.php', 'icon' => '▧'],
        ['key' => 'handovers', 'label' => 'Vehicle handovers', 'menu' => 'Leasing', 'menu_sort_order' => 20, 'sort_order' => 30, 'href' => 'modules/handovers/list.php', 'icon' => '⇄'],
        ['key' => 'clearance', 'label' => 'Clearance and ownership', 'menu' => 'Leasing', 'menu_sort_order' => 20, 'sort_order' => 40, 'href' => 'modules/clearance/list.php', 'icon' => '✓'],
        ['key' => 'contracts', 'label' => 'ENERSCI–Agent contracts', 'menu' => 'Leasing', 'menu_sort_order' => 20, 'sort_order' => 50, 'href' => 'modules/contracts/list.php', 'icon' => '▤'],
        ['key' => 'installments', 'label' => 'Instalment schedule', 'menu' => 'Finance', 'menu_sort_order' => 30, 'sort_order' => 10, 'href' => 'modules/installments/list.php', 'icon' => '◷'],
        ['key' => 'payments', 'label' => 'Payments and receipts', 'menu' => 'Finance', 'menu_sort_order' => 30, 'sort_order' => 20, 'href' => 'modules/payments/list.php', 'icon' => '▰'],
        ['key' => 'payment-history', 'label' => 'Payment History', 'menu' => 'Finance', 'menu_sort_order' => 30, 'sort_order' => 25, 'href' => 'modules/payments/history.php', 'icon' => '◷', 'required_permission' => 'view_own_payment_history'],
        ['key' => 'reconciliation', 'label' => 'Reconciliation', 'menu' => 'Finance', 'menu_sort_order' => 30, 'sort_order' => 30, 'href' => 'modules/reconciliation/list.php', 'icon' => '≋'],
        ['key' => 'arrears', 'label' => 'Arrears and recovery', 'menu' => 'Finance', 'menu_sort_order' => 30, 'sort_order' => 40, 'href' => 'modules/arrears/list.php', 'icon' => '⚑'],
        ['key' => 'reports', 'label' => 'Reports', 'menu' => 'Reports', 'menu_sort_order' => 40, 'sort_order' => 10, 'href' => 'modules/reports/list.php', 'icon' => '↗', 'required_permission' => 'manage_organisations'],
        ['key' => 'support', 'label' => 'Support tickets', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 10, 'href' => 'modules/support/list.php', 'icon' => '◌'],
        ['key' => 'masters', 'label' => 'Master data', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 20, 'href' => 'modules/masters/list.php', 'icon' => '▤'],
        ['key' => 'users', 'label' => 'Users', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 30, 'href' => 'modules/users/list.php', 'icon' => '♙'],
        ['key' => 'audit', 'label' => 'Audit trail', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 40, 'href' => 'modules/audit/list.php', 'icon' => '≡', 'supports_write' => false, 'supports_approve' => false],
        ['key' => 'access-control', 'label' => 'Access controls', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 50, 'href' => 'modules/access-control/list.php', 'icon' => '⚙', 'required_permission' => 'manage_organisations'],
        ['key' => 'languages', 'label' => 'Languages & translations', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 60, 'href' => 'modules/languages/list.php', 'icon' => '文', 'required_permission' => 'manage_organisations'],
        ['key' => 'notification-settings', 'label' => 'Notification templates', 'menu' => 'Administration', 'menu_sort_order' => 50, 'sort_order' => 70, 'href' => 'modules/notifications/settings.php', 'icon' => '✉', 'required_permission' => 'manage_organisations'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::DEFAULT_MODULES as $definition) {
                $module = WorkspaceModule::query()->firstOrCreate(
                    ['key' => $definition['key']],
                    $definition + ['is_system' => true],
                );

                $permissionNames = [
                    'read' => 'View '.$module->label,
                    'write' => 'Create and edit '.$module->label,
                    'approve' => 'Approve '.$module->label,
                    'export' => 'Export '.$module->label,
                ];
                foreach ($permissionNames as $action => $name) {
                    if ($action === 'write' && ! $module->supports_write) {
                        continue;
                    }
                    if ($action === 'approve' && ! $module->supports_approve) {
                        continue;
                    }
                    if ($action === 'export' && ! $module->supports_export) {
                        continue;
                    }
                    Permission::query()->firstOrCreate(['code' => $module->key.'.'.$action], ['name' => $name]);
                }
            }

            WorkspaceModule::query()
                ->where('key', 'agency-payment-history')
                ->update(['required_permission' => 'view_agency_payment_history']);
            WorkspaceModule::query()
                ->where('key', 'quotes')
                ->update([
                    'required_permission' => 'quotes.read',
                    'supports_write' => false,
                    'supports_approve' => true,
                    'supports_export' => false,
                ]);

            $quotationPermissions = Permission::query()
                ->whereIn('code', ['quotes.read', 'quotes.approve'])
                ->pluck('id');
            Role::query()
                ->whereNull('organisation_id')
                ->whereIn('slug', ['agent-admin-owner', 'agent-manager', 'collection-agent'])
                ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($quotationPermissions));

            $superadmin = Role::query()->whereNull('organisation_id')->where('slug', 'superadmin')->first();
            if ($superadmin) {
                $superadmin->permissions()->syncWithoutDetaching(
                    Permission::query()->where('code', 'like', '%.%')->pluck('id')->all(),
                );
            }

            $agencyPaymentHistoryPermission = Permission::query()->firstOrCreate(
                ['code' => 'view_agency_payment_history'],
                ['name' => 'View agency payment history'],
            );
            Role::query()
                ->whereNull('organisation_id')
                ->whereIn('slug', ['agent-admin-owner', 'agent-manager', 'collection-agent', 'superadmin'])
                ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$agencyPaymentHistoryPermission->getKey()]));
        });
    }
}
