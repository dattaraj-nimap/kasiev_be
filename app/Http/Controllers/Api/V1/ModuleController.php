<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\WorkspaceModule;
use Database\Seeders\WorkspaceModuleSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleController extends Controller
{
    public function workspaceIndex(): JsonResponse
    {
        $this->ensureModulesSeeded();

        $modules = WorkspaceModule::query()->where('is_active', true)
            ->orderBy('menu_sort_order')->orderBy('sort_order')->get();

        return response()->json(['data' => ['modules' => $modules]]);
    }

    public function index(): JsonResponse
    {
        $this->ensureModulesSeeded();

        return response()->json(['data' => ['modules' => WorkspaceModule::query()->orderBy('menu_sort_order')->orderBy('sort_order')->get()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9-]*$/', 'unique:workspace_modules,key'],
            'label' => ['required', 'string', 'max:150'],
            'menu' => ['required', 'string', 'max:100'],
            'href' => ['required', 'string', 'max:255', 'regex:/^modules\/[a-z0-9-]+\/[a-z0-9-]+\.php$/'],
            'icon' => ['nullable', 'string', 'max:20'],
            'required_permission' => ['nullable', 'string', 'max:100'],
            'supports_write' => ['sometimes', 'boolean'],
            'supports_approve' => ['sometimes', 'boolean'],
            'supports_export' => ['sometimes', 'boolean'],
        ]);

        $module = DB::transaction(function () use ($validated): WorkspaceModule {
            $nextGroupOrder = (int) WorkspaceModule::query()->where('menu', $validated['menu'])->value('menu_sort_order');
            if ($nextGroupOrder === 0) {
                $nextGroupOrder = (int) WorkspaceModule::query()->max('menu_sort_order') + 10;
            }
            $nextItemOrder = (int) WorkspaceModule::query()->where('menu', $validated['menu'])->max('sort_order') + 10;
            $module = WorkspaceModule::query()->create(array_merge([
                'icon' => '•', 'required_permission' => null, 'supports_write' => true,
                'supports_approve' => true, 'supports_export' => true, 'is_active' => true,
                'is_system' => false, 'menu_sort_order' => $nextGroupOrder, 'sort_order' => $nextItemOrder,
            ], $validated, ['icon' => $validated['icon'] ?? '•']));
            $this->syncModulePermissions($module);

            return $module;
        });

        return response()->json(['message' => 'Module added with its access-control permissions.', 'data' => $module], 201);
    }

    public function update(Request $request, WorkspaceModule $module): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:150'],
            'menu' => ['sometimes', 'required', 'string', 'max:100'],
            'href' => ['sometimes', 'required', 'string', 'max:255', 'regex:/^modules\/[a-z0-9-]+\/[a-z0-9-]+\.php$/'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:20'],
            'required_permission' => ['sometimes', 'nullable', 'string', 'max:100'],
            'supports_write' => ['sometimes', 'boolean'],
            'supports_approve' => ['sometimes', 'boolean'],
            'supports_export' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($module, $validated): void {
            if (isset($validated['menu']) && $validated['menu'] !== $module->menu) {
                $groupOrder = WorkspaceModule::query()->where('menu', $validated['menu'])->value('menu_sort_order');
                $validated['menu_sort_order'] = $groupOrder ?? ((int) WorkspaceModule::query()->max('menu_sort_order') + 10);
                $validated['sort_order'] = (int) WorkspaceModule::query()->where('menu', $validated['menu'])->max('sort_order') + 10;
            }
            $module->update($validated);
            $this->syncModulePermissions($module->fresh());
        });

        return response()->json(['message' => 'Module settings updated.', 'data' => $module->fresh()]);
    }

    private function ensureModulesSeeded(): void
    {
        if (! WorkspaceModule::query()->exists()) {
            app(WorkspaceModuleSeeder::class)->run();
        }
    }

    private function syncModulePermissions(WorkspaceModule $module): void
    {
        $actions = ['read' => 'View '];
        if ($module->supports_write) {
            $actions['write'] = 'Create and edit ';
        }
        if ($module->supports_approve) {
            $actions['approve'] = 'Approve ';
        }
        if ($module->supports_export) {
            $actions['export'] = 'Export ';
        }

        foreach ($actions as $action => $prefix) {
            Permission::query()->updateOrCreate(
                ['code' => $module->key.'.'.$action],
                ['name' => $prefix.$module->label],
            );
        }

        $disabledActions = [
            'write' => ! $module->supports_write,
            'approve' => ! $module->supports_approve,
            'export' => ! $module->supports_export,
        ];
        foreach ($disabledActions as $action => $disabled) {
            if (! $disabled) {
                continue;
            }
            Permission::query()->where('code', $module->key.'.'.$action)->first()?->roles()->detach();
        }

        if (! $module->is_active) {
            Permission::query()->where('code', 'like', $module->key.'.%')->each(fn (Permission $permission) => $permission->roles()->detach());

            return;
        }

        Role::query()->whereNull('organisation_id')->where('slug', 'superadmin')->first()?->permissions()
            ->syncWithoutDetaching(Permission::query()->where('code', 'like', $module->key.'.%')->pluck('id')->all());
    }
}
