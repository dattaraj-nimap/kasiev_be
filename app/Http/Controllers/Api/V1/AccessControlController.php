<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\WorkspaceModule;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\WorkspaceModuleSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccessControlController extends Controller
{
    public function index(): JsonResponse
    {
        $this->ensureDefaultsSeeded();

        $modules = WorkspaceModule::query()->where('is_active', true)->orderBy('menu_sort_order')->orderBy('sort_order')->get();

        $roles = Role::query()
            ->whereNull('organisation_id')
            ->with('permissions:id,code,name')
            ->get()
            ->sortBy(fn (Role $role): int => $this->roleOrder($role->slug))
            ->values()
            ->map(fn (Role $role): array => $this->formatRole($role));

        return response()->json([
            'data' => [
                'modules' => $modules->map(fn (WorkspaceModule $module): array => [
                    'key' => $module->key,
                    'label' => $module->label,
                    'menu' => $module->menu,
                    'supports_write' => $module->supports_write,
                    'supports_approve' => $module->supports_approve,
                    'supports_export' => $module->supports_export,
                ])->values(),
                'roles' => $roles,
            ],
        ]);
    }

    public function update(Request $request, string $role): JsonResponse
    {
        $this->ensureDefaultsSeeded();

        $roleModel = ctype_digit($role)
            ? Role::query()->whereNull('organisation_id')->findOrFail((int) $role)
            : Role::query()->whereNull('organisation_id')->where('slug', $role)->firstOrFail();

        abort_if($roleModel->slug === 'superadmin', 422, 'Superadmin permissions cannot be modified.');

        $modules = WorkspaceModule::query()->where('is_active', true)->get()->keyBy('key');
        $moduleKeys = $modules->keys()->all();
        $rules = ['permissions' => ['required', 'array']];
        foreach ($moduleKeys as $key) {
            $rules["permissions.{$key}"] = ['sometimes', 'array'];
            $rules["permissions.{$key}.read"] = ['sometimes', 'boolean'];
            $rules["permissions.{$key}.write"] = ['sometimes', 'boolean'];
            $rules["permissions.{$key}.approve"] = ['sometimes', 'boolean'];
            $rules["permissions.{$key}.export"] = ['sometimes', 'boolean'];
        }
        $validated = $request->validate($rules);

        $beforeMatrix = $this->buildMatrix($roleModel->load('permissions:id,code'));

        DB::transaction(function () use ($roleModel, $validated, $modules): void {
            $existingNonModuleIds = $roleModel->permissions()
                ->where('code', 'not like', '%.%')
                ->pluck('permissions.id')
                ->all();

            $targetCodes = [];
            foreach ($modules as $key => $module) {
                $row = $validated['permissions'][$key] ?? [];
                $write = $module->supports_write && (bool) ($row['write'] ?? false);
                $approve = $module->supports_approve && (bool) ($row['approve'] ?? false);
                $export = $module->supports_export && (bool) ($row['export'] ?? false);
                $read = (bool) ($row['read'] ?? false) || $write || $approve || $export;

                if (! $read) {
                    continue;
                }
                $targetCodes[] = "{$key}.read";
                if ($write) {
                    $targetCodes[] = "{$key}.write";
                }
                if ($approve) {
                    $targetCodes[] = "{$key}.approve";
                }
                if ($export) {
                    $targetCodes[] = "{$key}.export";
                }
            }

            $modulePermissionIds = Permission::query()
                ->whereIn('code', $targetCodes)
                ->pluck('id')
                ->all();

            $roleModel->permissions()->sync(array_values(array_unique(array_merge($existingNonModuleIds, $modulePermissionIds))));
        });

        $updatedRole = $roleModel->fresh('permissions:id,code,name');
        $afterMatrix = $this->buildMatrix($updatedRole);

        if (class_exists(AuditEvent::class)) {
            $membership = $request->user()?->memberships()->where('status', 'active')->first();
            if ($membership) {
                AuditEvent::query()->create([
                    'organisation_id' => $membership->organisation_id,
                    'actor_user_id' => $request->user()->getKey(),
                    'subject_type' => Role::class,
                    'subject_id' => $updatedRole->getKey(),
                    'action' => 'access_control.updated',
                    'before' => $beforeMatrix,
                    'after' => $afterMatrix,
                    'metadata' => ['role_slug' => $updatedRole->slug, 'role_name' => $updatedRole->name],
                    'ip_address' => $request->ip(),
                    'occurred_at' => now(),
                ]);
            }
        }

        return response()->json([
            'message' => 'Role permissions updated.',
            'data' => $this->formatRole($updatedRole),
        ]);
    }

    private function ensureDefaultsSeeded(): void
    {
        $seedRoles = ! Role::query()->whereNull('organisation_id')->where('slug', 'superadmin')->exists();
        if ($seedRoles) {
            app(RolesAndPermissionsSeeder::class)->run();
        }
        if ($seedRoles || ! WorkspaceModule::query()->exists()) {
            app(WorkspaceModuleSeeder::class)->run();
        }
    }

    private function roleOrder(string $slug): int
    {
        $order = [
            'superadmin' => 1,
            'management' => 2,
            'sales-officer' => 3,
            'verification-officer' => 4,
            'finance-officer' => 5,
            'fleet-supervisor' => 6,
            'support-officer' => 7,
            'auditor' => 8,
            'agent-admin-owner' => 9,
            'agent-manager' => 10,
            'collection-agent' => 11,
            'driver' => 12,
        ];

        return $order[$slug] ?? 99;
    }

    /** @return array<string, mixed> */
    private function formatRole(Role $role): array
    {
        return [
            'id' => $role->getKey(),
            'slug' => $role->slug,
            'name' => $role->name,
            'description' => $role->description ?: 'Organisation records in authorised modules',
            'is_system' => (bool) $role->is_system,
            'is_editable' => $role->slug !== 'superadmin',
            'permissions' => $this->buildMatrix($role),
            'codes' => $role->permissions->pluck('code')->values()->all(),
        ];
    }

    /** @return array<string, array<string, bool>> */
    private function buildMatrix(Role $role): array
    {
        $codes = $role->permissions->pluck('code')->flip();
        $isSuperadmin = $role->slug === 'superadmin';
        $matrix = [];

        foreach (WorkspaceModule::query()->orderBy('menu_sort_order')->orderBy('sort_order')->get() as $module) {
            $key = $module->key;
            $matrix[$key] = [
                'read' => $isSuperadmin || $codes->has("{$key}.read"),
                'write' => $module->supports_write && ($isSuperadmin || $codes->has("{$key}.write")),
                'approve' => $module->supports_approve && ($isSuperadmin || $codes->has("{$key}.approve")),
                'export' => $module->supports_export && ($isSuperadmin || $codes->has("{$key}.export")),
            ];
        }

        return $matrix;

    }
}
