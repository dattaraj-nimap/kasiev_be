<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrganisationResource;
use App\Models\Organisation;

class OrganisationController extends Controller
{
    public function show(): OrganisationResource
    {
        $organisation = Organisation::query()->firstOrFail();

        return new OrganisationResource($organisation->loadCount('agencies'));
    }
}
