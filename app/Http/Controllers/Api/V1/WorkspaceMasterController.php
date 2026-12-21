<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkspaceMasterController extends Controller
{
    private const MASTERS = [
        'regions' => 'regions', 'districts' => 'districts', 'support-categories' => 'support_categories',
        'vehicle-manufacturers' => 'vehicle_manufacturers', 'vehicle-models' => 'vehicle_models',
        'vehicle-categories' => 'vehicle_categories',
    ];

    public function index(Request $request, string $master): JsonResponse
    {
        $table = $this->table($master);
        $query = DB::table($table)->orderBy('name');
        if ($table === 'vehicle_models') {
            $filters = $request->validate(['manufacturer_id' => ['sometimes', 'integer', 'exists:vehicle_manufacturers,id']]);
            $query->when($filters['manufacturer_id'] ?? null, fn ($builder, int $manufacturerId) => $builder->where('manufacturer_id', $manufacturerId));

            return response()->json(['data' => $query->get(['id', 'manufacturer_id', 'name', 'active', 'created_at', 'updated_at'])]);
        }

        return response()->json(['data' => $query->get(['id', 'name', 'active', 'created_at', 'updated_at'])]);
    }

    public function store(Request $request, string $master): JsonResponse
    {
        $table = $this->table($master);
        $rules = ['name' => ['required', 'string', 'max:150'], 'active' => ['sometimes', 'boolean']];
        if ($table === 'vehicle_models') {
            $rules['manufacturer_id'] = ['required', 'integer', Rule::exists('vehicle_manufacturers', 'id')->where('active', true)];
            $rules['name'][] = Rule::unique($table, 'name')->where('manufacturer_id', $request->input('manufacturer_id'));
        } else {
            $rules['name'][] = Rule::unique($table, 'name');
        }
        $values = $request->validate($rules);
        $record = ['name' => $values['name'], 'active' => $values['active'] ?? true, 'created_at' => now(), 'updated_at' => now()];
        if ($table === 'vehicle_models') {
            $record['manufacturer_id'] = $values['manufacturer_id'];
        }
        $id = DB::table($table)->insertGetId($record);
        if ($table === 'regions') {
            DB::table('regions')->where('id', $id)->update(['is_active' => $values['active'] ?? true]);
        }

        return response()->json(['message' => 'Master record created.', 'data' => $this->record($table, $id)], 201);
    }

    public function update(Request $request, string $master, int $id): JsonResponse
    {
        $table = $this->table($master);
        $current = DB::table($table)->where('id', $id)->firstOrFail();
        $rules = ['name' => ['sometimes', 'required', 'string', 'max:150'], 'active' => ['sometimes', 'boolean']];
        if ($table === 'vehicle_models') {
            $rules['manufacturer_id'] = ['sometimes', 'required', 'integer', Rule::exists('vehicle_manufacturers', 'id')->where('active', true)];
            $manufacturerId = $request->input('manufacturer_id', $current->manufacturer_id);
            $rules['name'][] = Rule::unique($table, 'name')->where('manufacturer_id', $manufacturerId)->ignore($id);
        } else {
            $rules['name'][] = Rule::unique($table, 'name')->ignore($id);
        }
        $values = $request->validate($rules);
        abort_if($values === [], 422, 'Provide name or active to update.');
        if ($table === 'vehicle_models' && isset($values['manufacturer_id']) && ! isset($values['name'])) {
            abort_if(DB::table($table)->where('manufacturer_id', $values['manufacturer_id'])->where('name', $current->name)->where('id', '!=', $id)->exists(), 422, 'This manufacturer already has a model with the same name.');
        }
        DB::table($table)->where('id', $id)->update([...$values, 'updated_at' => now()]);
        if ($table === 'regions' && array_key_exists('active', $values)) {
            DB::table('regions')->where('id', $id)->update(['is_active' => $values['active']]);
        }

        return response()->json(['message' => 'Master record updated.', 'data' => $this->record($table, $id)]);
    }

    private function record(string $table, int $id): object
    {
        $columns = $table === 'vehicle_models'
            ? ['id', 'manufacturer_id', 'name', 'active', 'created_at', 'updated_at']
            : ['id', 'name', 'active', 'created_at', 'updated_at'];

        return DB::table($table)->where('id', $id)->first($columns);
    }

    private function table(string $master): string
    {
        abort_unless(isset(self::MASTERS[$master]), 404);

        return self::MASTERS[$master];
    }
}
