<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgencyStaffRequest;
use App\Http\Requests\UpdateAgencyStaffRequest;
use App\Http\Resources\AgencyStaffResource;
use App\Models\Agency;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AgencyStaffController extends Controller
{
    private const ASSIGNABLE_ROLE_SLUGS = ['agent-manager', 'collection-agent'];

    public function roles(Request $request): JsonResponse
    {
        $this->currentAgency($request);

        return response()->json([
            'data' => Role::query()
                ->whereNull('organisation_id')
                ->whereIn('slug', self::ASSIGNABLE_ROLE_SLUGS)
                ->with('permissions:id,code,name')
                ->orderBy('name')
                ->get(['id', 'slug', 'name', 'description'])
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'slug' => $role->slug,
                    'name' => $role->name,
                    'description' => $role->description,
                    'permissions' => $role->permissions->map(fn ($permission): array => [
                        'code' => $permission->code,
                        'name' => $permission->name,
                    ]),
                ]),
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request);
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:active,suspended'],
            'role_slug' => ['sometimes', 'in:agent-admin-owner,agent-manager,collection-agent'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $memberships = Membership::query()
            ->where('agency_id', $agency->getKey())
            ->where('organisation_id', $agency->organisation_id)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('slug', ['agent-admin-owner', ...self::ASSIGNABLE_ROLE_SLUGS]))
            ->with(['user:id,name,email,phone', 'roles.permissions:id,code,name'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['role_slug'] ?? null, fn (Builder $query, string $roleSlug) => $query->whereHas('roles', fn (Builder $roles) => $roles->where('slug', $roleSlug)))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('user', fn (Builder $userQuery) => $userQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return AgencyStaffResource::collection($memberships);
    }

    public function store(StoreAgencyStaffRequest $request): JsonResponse
    {
        $agency = $this->currentAgency($request);
        $values = $request->validated();
        $role = $this->assignableRole($values['role_slug']);

        $membership = DB::transaction(function () use ($request, $agency, $values, $role): Membership {
            $user = User::query()->create([
                'name' => $values['name'],
                'email' => $values['email'],
                'phone' => $values['phone'] ?? null,
                'password' => $values['password'],
                'status' => 'active',
                'preferred_locale' => 'en',
            ]);

            $membership = Membership::query()->create([
                'user_id' => $user->getKey(),
                'organisation_id' => $agency->organisation_id,
                'agency_id' => $agency->getKey(),
                'status' => 'active',
                'joined_at' => now(),
            ]);
            $membership->roles()->attach($role);

            $this->recordAudit($request, $agency, $membership, 'agency.staff_created', ['role_slug' => $role->slug]);

            return $membership;
        });

        return response()->json([
            'message' => 'Agency staff account created.',
            'data' => new AgencyStaffResource($membership->load(['user:id,name,email,phone', 'roles.permissions:id,code,name'])),
        ], 201);
    }

    public function update(UpdateAgencyStaffRequest $request, User $user): AgencyStaffResource
    {
        $agency = $this->currentAgency($request);
        $membership = Membership::query()
            ->where('agency_id', $agency->getKey())
            ->where('organisation_id', $agency->organisation_id)
            ->where('user_id', $user->getKey())
            ->with('roles')
            ->firstOrFail();

        abort_if(
            $membership->roles->contains('slug', 'agent-admin-owner'),
            409,
            'The agency owner account cannot be changed through staff management.',
        );
        abort_unless(
            $membership->roles->contains(fn (Role $role): bool => in_array($role->slug, self::ASSIGNABLE_ROLE_SLUGS, true)),
            404,
        );

        $values = $request->validated();
        abort_if($values === [], 422, 'Provide at least one staff field to update.');
        abort_if(
            ($values['status'] ?? null) === 'suspended' && $user->is($request->user()),
            409,
            'You cannot suspend your own account.',
        );

        DB::transaction(function () use ($request, $agency, $membership, $user, $values): void {
            $changes = [];

            foreach (['name', 'phone'] as $field) {
                if (array_key_exists($field, $values)) {
                    $changes[$field] = $values[$field];
                }
            }

            if ($changes !== []) {
                $user->update($changes);
            }

            if (isset($values['role_slug'])) {
                $role = $this->assignableRole($values['role_slug']);
                $membership->roles()->sync([$role->getKey()]);
            }

            if (isset($values['status'])) {
                $membership->update(['status' => $values['status']]);
            }

            $this->recordAudit($request, $agency, $membership, 'agency.staff_updated', [
                'updated_fields' => array_keys($values),
            ]);
        });

        return new AgencyStaffResource($membership->refresh()->load(['user:id,name,email,phone', 'roles.permissions:id,code,name']));
    }

    private function assignableRole(string $roleSlug): Role
    {
        return Role::query()
            ->whereNull('organisation_id')
            ->whereIn('slug', self::ASSIGNABLE_ROLE_SLUGS)
            ->where('slug', $roleSlug)
            ->firstOrFail();
    }

    private function currentAgency(Request $request): Agency
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $membership = $user->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn (Builder $query) => $query->where('code', 'manage_agency_users'))
            ->with('agency')
            ->first();

        abort_unless($membership?->agency instanceof Agency, 403, 'This account cannot manage agency staff.');
        abort_unless($membership->agency->status === 'active', 403, 'This agency account is not active.');

        return $membership->agency;
    }

    /** @param array<string, mixed> $metadata */
    private function recordAudit(
        Request $request,
        Agency $agency,
        Membership $membership,
        string $event,
        array $metadata,
    ): void {
        DB::table('audit_events')->insert([
            'organisation_id' => $agency->organisation_id,
            'agency_id' => $agency->getKey(),
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => Membership::class,
            'subject_id' => $membership->getKey(),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
