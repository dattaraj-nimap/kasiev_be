<?php

namespace App\Http\Resources;

use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgencyStaffResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Membership $membership */
        $membership = $this->resource;

        return [
            'id' => $membership->user->id,
            'name' => $membership->user->name,
            'email' => $membership->user->email,
            'phone' => $membership->user->phone,
            'status' => $membership->status,
            'roles' => $membership->roles->map(fn ($role): array => [
                'id' => $role->id,
                'slug' => $role->slug,
                'name' => $role->name,
                'permissions' => $role->permissions->map(fn ($permission): array => [
                    'code' => $permission->code,
                    'name' => $permission->name,
                ]),
            ]),
            'joined_at' => $membership->joined_at?->toISOString(),
        ];
    }
}
