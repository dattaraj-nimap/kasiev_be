<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RegionController extends Controller
{
    public function index(): JsonResponse
    {
        $regions = Region::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'country_code']);

        return response()->json(['data' => $regions]);
    }

    public function districts(): JsonResponse
    {
        $districts = DB::table('districts')
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $districts]);
    }
}
