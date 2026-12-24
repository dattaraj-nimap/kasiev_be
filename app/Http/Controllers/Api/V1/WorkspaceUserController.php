<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Membership;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceUserInvitation;
use App\Services\NotificationDispatcher;
use App\Support\UserProfilePdfDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class WorkspaceUserController extends Controller
{
    private const AGENCY_ROLES = ['agent-admin-owner', 'agent-manager', 'collection-agent', 'driver'];

    private const EXCLUDED_SUPERADMIN_ADD_ROLES = ['superadmin', 'driver', 'agent-admin-owner', 'agent-manager', 'collection-agent'];

    public function options(Request $request): JsonResponse
    {
        $context = $this->context($request);
        $rolesQuery = Role::query()->whereNull('organisation_id')->orderBy('name');
        if ($context['superadmin']) {
            $rolesQuery->whereNotIn('slug', self::EXCLUDED_SUPERADMIN_ADD_ROLES);
        } else {
            $rolesQuery->whereIn('slug', ['agent-manager', 'collection-agent']);
        }

        return response()->json(['data' => [
            'roles' => $rolesQuery->get(['id', 'slug', 'name']),
            'regions' => Region::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'agencies' => $context['superadmin'] ? Agency::query()->where('organisation_id', $context['organisation_id'])->where('status', 'active')->orderBy('name')->get(['id', 'name', 'region_id']) : [],
            'superadmin' => $context['superadmin'],
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        $context = $this->context($request);
        $allowedRoles = $context['superadmin']
            ? Role::query()->whereNull('organisation_id')->pluck('slug')->all()
            : ['agent-admin-owner', 'agent-manager', 'collection-agent'];
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'], 'status' => ['sometimes', 'in:draft,active,disabled'],
            'role' => ['sometimes', Rule::in($allowedRoles)],
            'region' => ['sometimes', 'string', 'max:150'], 'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $memberships = Membership::query()->where('organisation_id', $context['organisation_id'])
            ->when(! $context['superadmin'], fn (Builder $query) => $query->where('agency_id', $context['agency_id']))
            ->with(['user.region:id,name', 'roles:id,slug,name', 'agency.region:id,name'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('employee_id', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->whereHas('user', fn (Builder $user) => $user->where('status', $status)))
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->whereHas('roles', fn (Builder $roles) => $roles->where('slug', $role)))
            ->when($filters['region'] ?? null, fn (Builder $query, string $region) => $query->whereHas('user.region', fn (Builder $regions) => $regions->where('name', $region)))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('joined_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('joined_at', '<=', $date))
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('slug', $allowedRoles))
            ->orderByDesc('id')->paginate($filters['per_page'] ?? 15)->withQueryString();

        $memberships->getCollection()->transform(fn (Membership $membership): array => $this->resource($membership));

        $pendingInvitations = WorkspaceUserInvitation::query()
            ->leftJoin('regions', 'regions.id', '=', 'workspace_user_invitations.region_id')
            ->where('workspace_user_invitations.organisation_id', $context['organisation_id'])
            ->when(! $context['superadmin'], fn ($query) => $query->where('workspace_user_invitations.agency_id', $context['agency_id']))
            ->whereNull('workspace_user_invitations.accepted_at')
            ->whereIn('workspace_user_invitations.role_slug', $allowedRoles)
            ->when(($filters['status'] ?? null) !== null && $filters['status'] !== 'draft', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('workspace_user_invitations.name', 'like', "%{$search}%")
                        ->orWhere('workspace_user_invitations.email', 'like', "%{$search}%")
                        ->orWhere('workspace_user_invitations.employee_id', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('workspace_user_invitations.role_slug', $role))
            ->when($filters['region'] ?? null, fn ($query, string $region) => $query->where('regions.name', $region))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('workspace_user_invitations.created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('workspace_user_invitations.created_at', '<=', $date))
            ->orderByDesc('workspace_user_invitations.id')
            ->get([
                'workspace_user_invitations.id',
                'workspace_user_invitations.name',
                'workspace_user_invitations.email',
                'workspace_user_invitations.role_slug',
                'workspace_user_invitations.employee_id',
                'workspace_user_invitations.phone',
                'workspace_user_invitations.expires_at',
                'regions.name as region_name',
            ])
            ->map(fn (WorkspaceUserInvitation $invitation): array => [
                'id' => null,
                'membership_id' => null,
                'code' => $invitation->employee_id ?: '—',
                'name' => $invitation->name,
                'email' => $invitation->email,
                'role' => $invitation->role_slug,
                'region' => $invitation->region_name,
                'contact' => $invitation->phone,
                'mfa' => null,
                'status' => 'draft',
                'invitation_status' => $invitation->expires_at?->isFuture() ? 'sent' : 'expired',
                'record_type' => 'invitation',
            ])
            ->all();

        $response = $memberships->toArray();
        $response['pending_invitations'] = $pendingInvitations;
        $response['total'] = $memberships->total() + count($pendingInvitations);

        return response()->json($response);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $context = $this->context($request);
        $membership = $this->membershipQuery($context)->with(['user.region:id,name', 'roles:id,slug,name', 'agency.region:id,name'])->findOrFail($id);

        return response()->json(['data' => $this->resource($membership, true)]);
    }

    public function store(Request $request): JsonResponse
    {
        $context = $this->context($request);
        $values = $this->validateUser($request, $context, true);
        $role = Role::query()->whereNull('organisation_id')->where('slug', $values['role'])->firstOrFail();
        $agency = $this->agencyForRole($context, $values);
        $region = Region::query()->where('name', $values['region'])->where('active', true)->firstOrFail();

        $membership = DB::transaction(function () use ($request, $context, $values, $role, $agency, $region): Membership {
            $user = User::query()->create([
                'name' => $values['name'], 'email' => mb_strtolower($values['email']), 'phone' => $values['contact'] ?? null,
                'password' => Hash::make($values['password']), 'status' => 'draft', 'preferred_locale' => $this->locale(($values['preferredLanguages'][0] ?? 'English')),
                'preferred_locales' => array_values(array_unique(array_map(fn (string $language): string => $this->locale($language), $values['preferredLanguages'] ?? [$values['preferredLanguage'] ?? 'English']))),
                'first_name' => $values['firstName'] ?? null, 'last_name' => $values['lastName'] ?? null, 'employee_id' => $values['employeeId'] ?? null,
                'organization' => $values['organization'] ?? null, 'department' => $values['department'] ?? null, 'job_title' => $values['jobTitle'] ?? null,
                'branch' => $values['branch'] ?? null, 'manager' => $values['manager'] ?? null, 'timezone' => $values['timezone'] ?: 'Africa/Dar_es_Salaam',
                'region_id' => $region->id, 'mfa_status' => $values['mfa'] ?? 'Pending', 'account_locked' => ($values['locked'] ?? 'No') === 'Yes',
                'last_login_at' => isset($values['lastLogin']) ? $values['lastLogin'].' 00:00:00' : null, 'start_date' => $values['startDate'] ?? null, 'notes' => $values['notes'] ?? null,
            ]);
            $membership = Membership::query()->create([
                'user_id' => $user->id, 'organisation_id' => $context['organisation_id'], 'agency_id' => $agency?->id,
                'status' => 'suspended', 'joined_at' => now(),
            ]);
            $membership->roles()->attach($role);
            $this->audit($request, $context, $membership, 'workspace.user_created', ['role' => $role->slug]);

            return $membership->load(['user.region:id,name', 'roles:id,slug,name', 'agency.region:id,name']);
        });

        NotificationDispatcher::send('agency_user_changed', (int) $context['organisation_id'], [
            'user_name' => $membership->user->name,
            'role_name' => $role->name,
            'action_label' => 'Account created',
            'agency_name' => $agency?->name ?? 'Organisation',
        ], [
            'agency_id' => $agency?->id,
            'users' => [$membership->user],
        ]);

        return response()->json(['message' => 'User account created in draft status.', 'data' => $this->resource($membership, true)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $context = $this->context($request);
        $membership = $this->membershipQuery($context)->with(['user', 'roles'])->findOrFail($id);
        $values = $this->validateUser($request, $context, false, $membership->user_id);
        abort_if($values === [], 422, 'Provide at least one user field to update.');
        $role = isset($values['role']) ? Role::query()->whereNull('organisation_id')->where('slug', $values['role'])->firstOrFail() : null;
        $region = isset($values['region']) ? Region::query()->where('name', $values['region'])->where('active', true)->firstOrFail() : null;

        DB::transaction(function () use ($request, $context, $membership, $values, $role, $region): void {
            $map = ['contact' => 'phone', 'lastName' => 'last_name', 'employeeId' => 'employee_id', 'organization' => 'organization', 'department' => 'department', 'jobTitle' => 'job_title', 'branch' => 'branch', 'manager' => 'manager', 'timezone' => 'timezone', 'notes' => 'notes'];
            $changes = [];
            foreach (['name', 'email'] as $field) {
                if (array_key_exists($field, $values)) {
                    $changes[$field] = $field === 'email' ? mb_strtolower($values[$field]) : $values[$field];
                }
            }
            foreach ($map as $input => $column) {
                if (array_key_exists($input, $values)) {
                    $changes[$column] = $values[$input];
                }
            }
            if ($region) {
                $changes['region_id'] = $region->id;
            }
            if (array_key_exists('locked', $values)) {
                $changes['account_locked'] = $values['locked'] === 'Yes';
            }
            if (array_key_exists('preferredLanguages', $values)) {
                $locales = array_values(array_unique(array_map(fn (string $language): string => $this->locale($language), $values['preferredLanguages'])));
                $changes['preferred_locales'] = $locales;
                $changes['preferred_locale'] = $locales[0] ?? 'sw';
            }
            $membership->user->update($changes);
            if ($role) {
                $membership->roles()->sync([$role->id]);
            }
            $this->audit($request, $context, $membership, 'workspace.user_updated', ['fields' => array_keys($values)]);
        });

        $fresh = $membership->fresh()->load(['user.region:id,name', 'roles:id,slug,name', 'agency.region:id,name']);
        NotificationDispatcher::send('agency_user_changed', (int) $context['organisation_id'], [
            'user_name' => $fresh->user->name,
            'role_name' => $fresh->roles->pluck('name')->implode(', ') ?: 'User',
            'action_label' => 'Profile / role updated',
            'agency_name' => $fresh->agency?->name ?? 'Organisation',
        ], [
            'agency_id' => $fresh->agency_id,
            'users' => [$fresh->user],
        ]);

        return response()->json(['message' => 'User account updated.', 'data' => $this->resource($fresh, true)]);
    }

    public function status(Request $request, int $id): JsonResponse
    {
        $context = $this->context($request);
        $values = $request->validate(['action' => ['required', Rule::in(['active', 'disabled'])], 'note' => ['nullable', 'string', 'max:700']]);
        $membership = $this->membershipQuery($context)->with(['user', 'roles'])->findOrFail($id);
        abort_if($membership->user->is($request->user()) && $values['action'] === 'disabled', 409, 'You cannot disable your own account.');
        if ($values['action'] === 'active' && $membership->roles->contains('slug', 'driver')) {
            abort_unless($membership->user->driverProfiles()->where('status', 'active')->exists(), 409, 'A driver profile must exist before activating a driver account.');
        }

        DB::transaction(function () use ($request, $context, $membership, $values): void {
            $active = $values['action'] === 'active';
            $membership->user->update(['status' => $active ? 'active' : 'disabled']);
            $membership->update(['status' => $active ? 'active' : 'suspended']);
            $this->audit($request, $context, $membership, 'workspace.user_'.$values['action'], ['note' => $values['note'] ?? null]);
        });

        $fresh = $membership->fresh()->load(['user.region:id,name', 'roles:id,slug,name', 'agency.region:id,name']);
        NotificationDispatcher::send('agency_user_changed', (int) $context['organisation_id'], [
            'user_name' => $fresh->user->name,
            'role_name' => $fresh->roles->pluck('name')->implode(', ') ?: 'User',
            'action_label' => $values['action'] === 'active' ? 'Account activated' : 'Account disabled',
            'agency_name' => $fresh->agency?->name ?? 'Organisation',
        ], [
            'agency_id' => $fresh->agency_id,
            'users' => [$fresh->user],
        ]);

        return response()->json(['message' => 'User status updated.', 'data' => $this->resource($fresh, true)]);
    }

    public function pdf(Request $request, int $id): Response
    {
        $context = $this->context($request);
        $membership = $this->membershipQuery($context)->with(['user.region:id,name', 'roles:id,slug,name'])->findOrFail($id);
        $user = $membership->user;
        $languageLabels = ['sw' => 'Kiswahili', 'en' => 'English', 'fr' => 'French'];
        $preferredLanguages = array_map(
            fn (string $locale): string => $languageLabels[$locale] ?? 'English',
            $user->preferred_locales ?: [$user->preferred_locale ?: 'en'],
        );

        return UserProfilePdfDocument::download([
            'name' => $user->name,
            'role' => $membership->roles->pluck('name')->implode(', ') ?: 'User',
            'status' => ucfirst((string) $user->status),
            'sections' => [
                [
                    'title' => 'Contact information',
                    'fields' => [
                        ['label' => 'Email', 'value' => $user->email ?: '—'],
                        ['label' => 'Phone', 'value' => $user->phone ?: '—'],
                        ['label' => 'Region', 'value' => $user->region?->name ?: '—'],
                    ],
                ],
                [
                    'title' => 'Work details',
                    'fields' => [
                        ['label' => 'Organisation', 'value' => $user->organization ?: '—'],
                        ['label' => 'Department', 'value' => $user->department ?: '—'],
                        ['label' => 'Job title', 'value' => $user->job_title ?: '—'],
                        ['label' => 'Branch', 'value' => $user->branch ?: '—'],
                        ['label' => 'Manager', 'value' => $user->manager ?: '—'],
                        ['label' => 'Start date', 'value' => $user->start_date?->format('d M Y') ?? '—'],
                    ],
                ],
                [
                    'title' => 'Account and preferences',
                    'fields' => [
                        ['label' => 'Preferred languages', 'value' => implode(', ', $preferredLanguages)],
                        ['label' => 'Time zone', 'value' => $user->timezone ?: 'Africa/Dar_es_Salaam'],
                        ['label' => 'Two-factor status', 'value' => $user->mfa_status ?: '—'],
                        ['label' => 'Account access', 'value' => $user->account_locked ? 'Locked' : 'Available'],
                        ['label' => 'Last sign-in', 'value' => $user->last_login_at?->format('d M Y, H:i') ?? '—'],
                    ],
                ],
            ],
            'notes' => $user->notes,
        ]);
    }

    private function validateUser(Request $request, array $context, bool $creating, ?int $userId = null): array
    {
        $roles = $context['superadmin']
            ? Role::query()->whereNull('organisation_id')
                ->when($creating, fn (Builder $q) => $q->whereNotIn('slug', self::EXCLUDED_SUPERADMIN_ADD_ROLES), fn (Builder $q) => $q->where('slug', '!=', 'superadmin'))
                ->pluck('slug')->all()
            : ['agent-manager', 'collection-agent'];
        $rules = [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:180'],
            'email' => [$creating ? 'required' : 'sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'role' => [$creating ? 'required' : 'sometimes', Rule::in($roles)],
            'region' => [$creating ? 'required' : 'sometimes', 'string', 'max:150', Rule::exists('regions', 'name')->where('active', true)],
            'contact' => ['sometimes', 'nullable', 'string', 'max:30'],
            'lastName' => ['sometimes', 'nullable', 'string', 'max:150'], 'employeeId' => ['sometimes', 'nullable', 'string', 'max:150'],
            'organization' => ['sometimes', 'nullable', 'string', 'max:150'], 'department' => ['sometimes', 'nullable', 'string', 'max:150'],
            'jobTitle' => ['sometimes', 'nullable', 'string', 'max:150'], 'branch' => ['sometimes', 'nullable', 'string', 'max:150'],
            'manager' => ['sometimes', 'nullable', 'string', 'max:150'], 'timezone' => ['sometimes', 'nullable', 'string', 'max:150'],
            'preferredLanguages' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'preferredLanguages.*' => ['required', Rule::in(['Kiswahili', 'English', 'French'])],
            'preferredLanguage' => ['sometimes', Rule::in(['Kiswahili', 'English', 'French'])], 'mfa' => ['sometimes', Rule::in(['Enrolled', 'Pending'])],
            'lastLogin' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'locked' => ['sometimes', Rule::in(['No', 'Yes'])],
            'startDate' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'notes' => ['sometimes', 'nullable', 'string', 'max:700'],
        ];
        if ($creating) {
            $rules['password'] = ['required', 'confirmed', Password::min(12)];
            $rules['password_confirmation'] = ['required', 'string'];
        }

        return $request->validate($rules);
    }

    private function agencyForRole(array $context, array $values): ?Agency
    {
        if ($values['role'] === 'superadmin') {
            abort_unless($context['superadmin'], 403, 'Only a superadmin can create a superadmin account.');

            return null;
        }
        if (! $context['superadmin']) {
            return Agency::query()->whereKey($context['agency_id'])->firstOrFail();
        }
        $agencyName = trim((string) ($values['organization'] ?? ''));
        if (! in_array($values['role'] ?? '', self::AGENCY_ROLES, true)) {
            return $agencyName !== ''
                ? Agency::query()->where('organisation_id', $context['organisation_id'])->where('status', 'active')->where('name', $agencyName)->first()
                : null;
        }
        abort_if($agencyName === '', 422, 'organization must identify the agency for this role.');

        return Agency::query()->where('organisation_id', $context['organisation_id'])->where('status', 'active')->where('name', $agencyName)->firstOrFail();
    }

    private function context(Request $request): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $memberships = $user->memberships()->where('status', 'active')->with(['roles'])->get();
        $superadmin = $memberships->first(fn (Membership $membership): bool => $membership->roles->contains('slug', 'superadmin'));
        if ($superadmin) {
            return ['organisation_id' => $superadmin->organisation_id, 'agency_id' => null, 'superadmin' => true];
        }
        $membership = $memberships->first(fn (Membership $item): bool => $item->agency_id !== null && $item->roles->flatMap->permissions->contains('code', 'manage_agency_users'));
        abort_unless($membership?->agency_id, 403, 'An active agency membership with user management permission is required.');

        return ['organisation_id' => $membership->organisation_id, 'agency_id' => $membership->agency_id, 'superadmin' => false];
    }

    private function membershipQuery(array $context): Builder
    {
        return Membership::query()->where('organisation_id', $context['organisation_id'])
            ->when(! $context['superadmin'], fn (Builder $query) => $query->where('agency_id', $context['agency_id']));
    }

    private function resource(Membership $membership, bool $includeAudit = false): array
    {
        $user = $membership->user;
        $role = $membership->roles->first();
        $data = [
            'id' => $user->id, 'membership_id' => $membership->id, 'code' => $user->employee_id ?: '—',
            'name' => $user->name, 'email' => $user->email, 'role' => $role?->slug, 'region' => $user->region?->name,
            'contact' => $user->phone, 'lastName' => $user->last_name, 'employeeId' => $user->employee_id,
            'organization' => $user->organization, 'department' => $user->department, 'jobTitle' => $user->job_title, 'branch' => $user->branch,
            'manager' => $user->manager, 'timezone' => $user->timezone ?: 'Africa/Dar_es_Salaam',
            'preferredLanguages' => array_map(fn (string $locale): string => $this->language($locale), $user->preferred_locales ?: [$user->preferred_locale ?: 'en']),
            'preferredLanguage' => $this->language($user->preferred_locale ?: 'en'), 'locked' => $user->account_locked ? 'Yes' : 'No',
            'status' => $user->status, 'notes' => $user->notes,
            'agency_id' => $membership->agency_id, 'agency' => $membership->agency?->name,
        ];
        if ($includeAudit) {
            $data['audit'] = DB::table('audit_events')
                ->where('subject_type', Membership::class)
                ->where('subject_id', $membership->id)
                ->orderBy('id')
                ->get()
                ->map(function (object $event): array {
                    $metadata = json_decode($event->metadata ?? '{}', true) ?: [];
                    $notes = $metadata['note'] ?? null;
                    if ($notes === null && $event->event === 'workspace.staff_invitation_claimed' && isset($metadata['role'])) {
                        $notes = 'Role: '.ucwords(str_replace('-', ' ', (string) $metadata['role']));
                    }

                    return [
                        'date' => $event->created_at,
                        'actor' => User::query()->whereKey($event->actor_id)->value('name'),
                        'action' => $event->event,
                        'notes' => $notes,
                    ];
                })
                ->all();
        }

        return $data;
    }

    private function locale(string $language): string
    {
        return match ($language) {
            'Kiswahili' => 'sw', 'French' => 'fr', default => 'en',
        };
    }

    private function language(string $locale): string
    {
        return match ($locale) {
            'sw' => 'Kiswahili',
            'fr' => 'French',
            default => 'English',
        };
    }

    private function audit(Request $request, array $context, Membership $membership, string $event, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $membership->agency_id,
            'actor_id' => $request->user()->id, 'event' => $event, 'subject_type' => Membership::class,
            'subject_id' => $membership->id, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
