<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Support\RecordCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:150'], 'category' => ['sometimes', 'string', 'max:100'],
            'from' => ['sometimes', 'date_format:Y-m-d'], 'to' => ['sometimes', 'date_format:Y-m-d'],
            'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organisation = Organisation::query()->firstOrFail();
        $query = $this->baseQuery($organisation->getKey())
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('audit_events.subject_type', 'like', '%'.$v.'%'))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('audit_events.created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('audit_events.created_at', '<=', $v))
            ->when($filters['search'] ?? null, function ($q, $v): void {
                $q->where(function ($w) use ($v): void {
                    $w->where('audit_events.event', 'like', '%'.$v.'%')->orWhere('audit_events.subject_type', 'like', '%'.$v.'%')
                        ->orWhere('audit_events.subject_id', 'like', '%'.$v.'%')->orWhere('users.name', 'like', '%'.$v.'%')
                        ->orWhere('users.email', 'like', '%'.$v.'%')->orWhere('audit_events.metadata', 'like', '%'.$v.'%');
                });
            });
        $paginator = $query->orderByDesc('audit_events.created_at')->orderByDesc('audit_events.id')
            ->paginate($filters['per_page'] ?? 25)->withQueryString();

        return response()->json(['data' => $paginator->getCollection()->map(fn ($row) => $this->resource($row)), 'meta' => [
            'current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total(),
        ], 'filters' => $filters]);
    }

    public function show(int $id): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();
        $row = $this->baseQuery($organisation->getKey())->where('audit_events.id', $id)->firstOrFail();

        return response()->json(['data' => $this->resource($row, true)]);
    }

    private function baseQuery(int $organisationId)
    {
        return DB::table('audit_events')->leftJoin('users', 'users.id', '=', 'audit_events.actor_id')
            ->leftJoin('agencies', 'agencies.id', '=', 'audit_events.agency_id')
            ->where('audit_events.organisation_id', $organisationId)
            ->select('audit_events.*', 'users.name as actor_name', 'users.email as actor_email', 'agencies.name as agency_name');
    }

    private function resource(object $row, bool $detail = false): array
    {
        $meta = is_array($row->metadata) ? $row->metadata : (json_decode($row->metadata ?? '{}', true) ?: []);
        $type = class_basename($row->subject_type ?? 'Record');
        $actorRoles = $row->actor_id ? DB::table('memberships')->join('membership_role', 'membership_role.membership_id', '=', 'memberships.id')
            ->join('roles', 'roles.id', '=', 'membership_role.role_id')->where('memberships.user_id', $row->actor_id)->where('memberships.status', 'active')
            ->orderBy('roles.id')->value('roles.name') : null;
        $result = [
            'id' => $row->id, 'code' => RecordCode::for('audit', $row->id),
            'name' => $row->event, 'date' => $row->created_at, 'actor' => $row->actor_name,
            'role' => $actorRoles, 'action' => $row->event, 'entity' => $type, 'record_type' => $type,
            'reference' => $meta['reference'] ?? $meta['code'] ?? $meta['lease_number'] ?? null,
            'external_reference' => $meta['reference'] ?? $meta['code'] ?? $meta['lease_number'] ?? null,
            'status' => $meta['status'] ?? (str_contains($row->event, 'approved') ? 'approved' : (str_contains($row->event, 'rejected') ? 'rejected' : 'completed')),
            'agency' => $row->agency_name,
        ];
        if ($detail) {
            $result += ['subject_id' => $row->subject_id, 'actor_id' => $row->actor_id, 'actor_email' => $row->actor_email,
                'before' => $meta['before'] ?? null, 'after' => $meta['after'] ?? null, 'notes' => $meta['notes'] ?? $meta['note'] ?? $meta['decision_note'] ?? null,
                'metadata' => $meta, 'ip_address' => $row->ip_address, 'updated_at' => $row->updated_at];
        }

        return $result;
    }
}
