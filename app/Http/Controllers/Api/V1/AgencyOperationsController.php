<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ActivatePendingLease;
use App\Http\Controllers\Controller;
use App\Http\Resources\DriverResource;
use App\Http\Resources\LeaseResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SupportRequestResource;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Driver;
use App\Models\Installment;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Region;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationDispatcher;
use App\Services\PesapalClient;
use App\Support\HandoverPdfDocument;
use App\Support\RecordCode;
use App\Support\SimplePdfDocument;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AgencyOperationsController extends Controller
{
    private const MODULES = ['agreements', 'arrears', 'clearance', 'contracts', 'drivers', 'handovers', 'installments', 'payments', 'reconciliation', 'support'];

    private const SUPPORT_STAFF_ROLE_SLUGS = ['superadmin', 'management', 'sales-officer', 'verification-officer', 'finance-officer', 'fleet-supervisor', 'support-officer', 'auditor'];

    public function options(Request $request): JsonResponse
    {
        $availableGroups = [
            'agencies', 'drivers', 'leases', 'overdue_installments', 'vehicles', 'handover_vehicles',
            'payments', 'invoices', 'support_categories', 'assignees', 'regions', 'districts',
            'vehicle_manufacturers', 'vehicle_models', 'agent_applications',
        ];
        $requestedGroups = $request->query('only');
        if (is_string($requestedGroups) && trim($requestedGroups) !== '') {
            $requestedGroups = array_values(array_intersect(
                $availableGroups,
                array_unique(array_filter(array_map('trim', explode(',', $requestedGroups))))
            ));
        } else {
            $requestedGroups = null;
        }
        $wants = static fn (string $group): bool => $requestedGroups === null || in_array($group, $requestedGroups, true);

        $user = $request->user();
        $isSupportOfficer = $user?->memberships()
            ->where('status', 'active')
            ->whereNull('agency_id')
            ->whereHas('roles', fn (Builder $query) => $query->where('slug', 'support-officer'))
            ->exists();
        $permission = $user?->hasPermission('manage_drivers')
            ? 'manage_drivers'
            : ($user?->hasPermission('manage_collections') ? 'manage_collections' : ($isSupportOfficer ? 'support.read' : 'manage_collections'));
        $context = $this->context($request, $permission);
        if ($context['support_officer']) {
            $supportOptions = [];
            if ($wants('support_categories')) {
                $supportOptions['support_categories'] = DB::table('support_categories')
                    ->where('active', true)->orderBy('name')->get(['id', 'name', 'active']);
            }
            if ($wants('assignees')) {
                $supportOptions['assignees'] = $this->supportAssignees($context['organisation_id']);
            }

            return response()->json(['data' => $supportOptions]);
        }
        $agencyId = $context['agency_id'] ?? $request->integer('agency_id');
        $this->assertAgencyAccess($context, $agencyId);

        $options = [];
        if ($wants('agencies')) {
            $options['agencies'] = $context['superadmin']
                ? Agency::query()->where('organisation_id', $context['organisation_id'])->where('status', 'active')->orderBy('name')->get(['id', 'name', 'region_id'])
                : Agency::query()->whereKey($agencyId)->get(['id', 'name', 'region_id']);
        }
        if ($wants('drivers')) {
            $options['drivers'] = Driver::query()->where('organisation_id', $context['organisation_id'])
                ->when($agencyId, fn (Builder $query) => $query->where('agency_id', $agencyId))
                ->where('status', 'active')->with('user:id,name,phone')->orderBy('id')->get()
                ->map(fn (Driver $driver): array => ['id' => $driver->id, 'code' => RecordCode::for('drivers', $driver->id), 'agency_id' => $driver->agency_id, 'driver_number' => $driver->driver_number, 'name' => $driver->user?->name, 'phone' => $driver->user?->phone]);
        }
        if ($wants('leases')) {
            $options['leases'] = Lease::query()->where('organisation_id', $context['organisation_id'])
                ->when($agencyId, fn (Builder $query) => $query->where('agency_id', $agencyId))
                ->with(['driver.user:id,name', 'vehicle:id,registration_number'])->orderByDesc('id')->get()
                ->map(fn (Lease $lease): array => ['id' => $lease->id, 'code' => RecordCode::for('agreements', $lease->id), 'agency_id' => $lease->agency_id, 'lease_number' => $lease->lease_number, 'driver_id' => $lease->driver_id, 'driver_name' => $lease->driver?->user?->name, 'vehicle_id' => $lease->vehicle_id, 'vehicle' => $lease->vehicle?->registration_number, 'status' => $lease->status]);
        }
        if ($wants('overdue_installments') && $request->boolean('include_overdue_installments')) {
            $options['overdue_installments'] = Installment::query()
                ->where('status', 'due')
                ->whereDate('due_date', '<', now('Africa/Dar_es_Salaam')->toDateString())
                ->whereHas('lease', fn (Builder $query) => $query
                    ->where('organisation_id', $context['organisation_id'])
                    ->when($agencyId, fn (Builder $leaseQuery) => $leaseQuery->where('agency_id', $agencyId)))
                ->whereHas('lease.driver.user', fn (Builder $query) => $query->whereNotNull('phone')->where('phone', '!=', ''))
                ->with(['lease:id,lease_number,agency_id,driver_id', 'lease.driver.user:id,name,phone'])
                ->orderBy('due_date')
                ->get()
                ->map(fn (Installment $installment): array => [
                    'id' => $installment->id,
                    'lease_id' => $installment->lease_id,
                    'agency_id' => $installment->lease->agency_id,
                    'lease_number' => $installment->lease->lease_number,
                    'installment_number' => $installment->installment_number,
                    'driver_id' => $installment->lease->driver_id,
                    'driver_name' => $installment->lease->driver?->user?->name,
                    'contact' => $installment->lease->driver?->user?->phone,
                    'amount' => $installment->amount,
                    'due_date' => $installment->due_date?->toDateString(),
                ])
                ->values();
        }
        if ($wants('vehicles')) {
            $options['vehicles'] = Vehicle::query()->where('organisation_id', $context['organisation_id'])
                ->when($agencyId, fn (Builder $query) => $query->where('agency_id', $agencyId))
                ->where('status', 'available')->orderBy('registration_number')->get(['id', 'agency_id', 'registration_number', 'manufacturer', 'model']);
        }
        if ($wants('handover_vehicles')) {
            $options['handover_vehicles'] = Vehicle::query()->where('organisation_id', $context['organisation_id'])
                ->when($agencyId, fn (Builder $query) => $query->where('agency_id', $agencyId))
                ->where('status', 'assigned')->orderBy('registration_number')->get(['id', 'agency_id', 'registration_number', 'manufacturer', 'model']);
        }
        if ($wants('payments')) {
            $options['payments'] = Payment::query()->where('organisation_id', $context['organisation_id'])
                ->when($agencyId, fn (Builder $query) => $query->where('agency_id', $agencyId))
                ->whereIn('status', ['received', 'paid'])->orderByDesc('id')->get(['id', 'agency_id', 'reference', 'amount', 'payment_method', 'status'])
                ->map(fn (Payment $payment): array => ['id' => $payment->id, 'code' => RecordCode::for('payments', $payment->id), 'agency_id' => $payment->agency_id, 'name' => RecordCode::for('payments', $payment->id).' · TZS '.number_format((float) $payment->amount, 0).' ('.$payment->reference.')', 'reference' => $payment->reference, 'amount' => $payment->amount, 'channel' => $payment->channel ?? $payment->payment_method, 'status' => $payment->status]);
        }
        if ($wants('invoices')) {
            $options['invoices'] = Invoice::query()->where('organisation_id', $context['organisation_id'])
                ->when($agencyId, fn (Builder $query) => $query->where('agency_id', $agencyId))
                ->get(['id', 'agency_id', 'invoice_number', 'total_amount']);
        }
        if ($wants('support_categories')) {
            $options['support_categories'] = DB::table('support_categories')->where('active', true)->orderBy('name')->get(['id', 'name', 'active']);
        }
        if ($wants('assignees')) {
            $options['assignees'] = $this->supportAssignees($context['organisation_id']);
        }
        if ($wants('regions')) {
            $options['regions'] = DB::table('regions')->where('active', true)->orderBy('name')->get(['id', 'name', 'active']);
        }
        if ($wants('districts')) {
            $options['districts'] = DB::table('districts')->where('active', true)->orderBy('name')->get(['id', 'name', 'active']);
        }
        if ($wants('vehicle_manufacturers')) {
            $options['vehicle_manufacturers'] = DB::table('vehicle_manufacturers')->where('active', true)->orderBy('name')->get(['id', 'name', 'active']);
        }
        if ($wants('vehicle_models')) {
            $options['vehicle_models'] = DB::table('vehicle_models')->join('vehicle_manufacturers', 'vehicle_manufacturers.id', '=', 'vehicle_models.manufacturer_id')->where('vehicle_models.active', true)->where('vehicle_manufacturers.active', true)->orderBy('vehicle_models.name')->get(['vehicle_models.id', 'vehicle_models.manufacturer_id', 'vehicle_models.name', 'vehicle_models.active']);
        }
        if ($wants('agent_applications')) {
            $options['agent_applications'] = $context['superadmin']
                ? Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'agent')->with('agency:id,name')->orderByDesc('id')->get()->map(fn (Application $application): array => ['id' => $application->id, 'agency_id' => $application->agency_id, 'name' => data_get($application->details, 'name'), 'email' => data_get($application->details, 'email'), 'region' => data_get($application->details, 'region'), 'status' => $application->status, 'agency' => $application->agency?->name])
                : [];
        }

        return response()->json(['data' => $options]);
    }

    public function index(Request $request, string $module): JsonResponse
    {
        $this->ensureModule($module);
        $context = $this->context($request, $this->permissionFor($module));
        $filters = $request->validate([
            'agency_id' => ['sometimes', 'integer'], 'driver_id' => ['sometimes', 'integer'], 'lease_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'string', 'max:30'], 'search' => ['sometimes', 'string', 'max:180'],
            'assignment' => ['sometimes', 'in:unassigned,assigned'], 'follow_up' => ['sometimes', 'in:due'],
            'region' => ['sometimes', 'string', 'max:120'], 'priority' => ['sometimes', 'string', 'max:30'], 'risk' => ['sometimes', 'string', 'max:30'],
            'plan' => ['sometimes', 'string', 'max:60'], 'channel' => ['sometimes', 'string', 'max:60'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'], 'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'category_id' => ['sometimes', 'integer'], 'category' => ['sometimes', 'string', 'max:150'],
        ]);
        $agencyId = $context['agency_id'] ?? ($filters['agency_id'] ?? null);
        if (! $context['superadmin'] && ! $context['support_officer']) {
            $this->assertAgencyAccess($context, $agencyId);
        }
        if ($module === 'drivers') {
            return $this->driverIndex($filters, $context, $agencyId);
        }
        $query = match ($module) {
            'agreements' => Lease::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn (Builder $q, string $region) => $q->whereHas('agency.region', fn (Builder $r) => $r->where('name', $region)))->with(['agency:id,name', 'driver.user:id,name,phone', 'vehicle:id,registration_number,model'])->when($filters['driver_id'] ?? null, fn (Builder $q, int $id) => $q->where('driver_id', $id))->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status === 'complete' ? 'completed' : $status))->when($filters['plan'] ?? null, fn (Builder $q, string $plan) => $q->where('plan', $plan))->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $s) => $s->where('lease_number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))->latest('id'),
            'arrears' => DB::table('arrears_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn ($q, string $region) => $q->whereIn('agency_id', Agency::query()->whereHas('region', fn (Builder $r) => $r->where('name', $region))->select('id')))->when($filters['driver_id'] ?? null, fn ($q, int $id) => $q->where('driver_id', $id))->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status === 'completed' ? 'complete' : $status))->when($filters['assignment'] ?? null, function (QueryBuilder $q, string $assignment): void {
                if ($assignment === 'unassigned') {
                    $q->whereNull('assigned_to_user_id');

                    return;
                }

                $q->whereNotNull('assigned_to_user_id');
            })->when(($filters['follow_up'] ?? null) === 'due', fn (QueryBuilder $q) => $q->where('status', 'assigned')->whereNotNull('assigned_to_user_id')->whereNotNull('next_contact')->whereDate('next_contact', '<=', now('Africa/Dar_es_Salaam')->toDateString()))->when($filters['priority'] ?? null, fn ($q, string $priority) => $q->where('priority', $priority))->when($filters['search'] ?? null, fn ($q, string $search) => $q->where(fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('contact', 'like', "%{$search}%")))->orderByDesc('due_date'),
            'clearance' => DB::table('clearance_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn ($q, string $region) => $q->whereIn('agency_id', Agency::query()->whereHas('region', fn (Builder $r) => $r->where('name', $region))->select('id')))->when($filters['driver_id'] ?? null, fn ($q, int $id) => $q->where('driver_id', $id))->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))->when($filters['search'] ?? null, fn ($q, string $search) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('certificate', 'like', "%{$search}%")))->orderByDesc('date'),
            'contracts' => DB::table('agent_contracts')->where('organisation_id', $context['organisation_id'])->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))->when($filters['region'] ?? null, fn ($q, string $region) => $q->whereIn('application_id', Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'agent')->where('details->region', $region)->select('id')))->when($filters['search'] ?? null, fn ($q, string $search) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('version', 'like', "%{$search}%")))->orderByDesc('date'),
            'handovers' => DB::table('handover_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn ($q, string $region) => $q->whereIn('agency_id', Agency::query()->whereHas('region', fn (Builder $r) => $r->where('name', $region))->select('id')))->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))->when($filters['condition'] ?? null, fn ($q, string $condition) => $q->where('condition', $condition))->when($filters['search'] ?? null, fn ($q, string $search) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('charger', 'like', "%{$search}%")))->orderByDesc('date'),
            'reconciliation' => DB::table('reconciliation_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn ($q, string $region) => $q->whereIn('agency_id', Agency::query()->whereHas('region', fn (Builder $r) => $r->where('name', $region))->select('id')))->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))->when($filters['channel'] ?? null, fn ($q, string $channel) => $q->where('payment_channel', $channel))->when($filters['search'] ?? null, fn ($q, string $search) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('statement', 'like', "%{$search}%")->orWhere('external_reference', 'like', "%{$search}%")))->orderByDesc('date'),
            'support' => DB::table('support_tickets')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))->when($filters['priority'] ?? null, fn ($q, string $priority) => $q->where('priority', $priority))->when($filters['category_id'] ?? null, fn ($q, int $categoryId) => $q->where('category_id', $categoryId))->when($filters['category'] ?? null, fn ($q, string $category) => $q->whereIn('category_id', DB::table('support_categories')->where('name', $category)->select('id')))->when($filters['search'] ?? null, fn ($q, string $search) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('contact', 'like', "%{$search}%")->orWhere('assignee', 'like', "%{$search}%")))->orderByDesc('due_date'),
            'drivers' => Driver::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with(['agency:id,name', 'user:id,name,email,phone', 'region:id,name'])->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $s) => $s->where('driver_number', 'like', "%{$search}%")->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))))->latest('id'),
            'installments' => Installment::query()->whereHas('lease', fn (Builder $q) => $q->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $a) => $a->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn (Builder $a, string $region) => $a->whereHas('agency.region', fn (Builder $r) => $r->where('name', $region))))->with(['lease.agency:id,name', 'lease.driver.user:id,name,phone'])->when($filters['lease_id'] ?? null, fn (Builder $q, int $id) => $q->where('lease_id', $id))->when($filters['status'] ?? null, function (Builder $q, string $status): void {
                if ($status === 'paid') {
                    $q->where('status', 'paid');
                } elseif ($status === 'overdue') {
                    $q->where('status', 'due')->whereDate('due_date', '<', now('Africa/Dar_es_Salaam')->toDateString());
                } elseif ($status === 'open') {
                    $q->where('status', 'due')->whereDate('due_date', '>=', now('Africa/Dar_es_Salaam')->toDateString());
                } else {
                    $q->where('status', $status);
                }
            })->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->whereHas('lease', fn (Builder $l) => $l->where('lease_number', 'like', "%{$search}%")))->orderBy('due_date'),
            default => Payment::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->when($filters['region'] ?? null, fn (Builder $q, string $region) => $q->where(function (Builder $regionQuery) use ($region): void {
                $regionQuery->whereHas('lease.agency.region', fn (Builder $r) => $r->where('name', $region))->orWhereHas('invoice.salesOrder.agency.region', fn (Builder $r) => $r->where('name', $region));
            }))->with(['lease:id,lease_number', 'invoice:id,invoice_number', 'driver.user:id,name,phone'])->when($filters['driver_id'] ?? null, fn (Builder $q, int $id) => $q->where('driver_id', $id))->when($filters['status'] ?? null, function (Builder $q, string $status): void {
                if ($status === 'awaiting_review') {
                    $q->where('status', 'received');

                    return;
                }

                $q->where('status', $status);
            })->when($filters['channel'] ?? null, fn (Builder $q, string $channel) => $q->where('payment_method', $channel))->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where('reference', 'like', "%{$search}%"))->latest('id'),
        };
        if (isset($filters['date_from'])) {
            $column = match ($module) {
                'agreements' => 'start_date', 'arrears' => 'due_date', 'clearance' => 'date', 'contracts' => 'date', 'handovers' => 'date', 'installments' => 'due_date', 'payments' => 'payment_date', 'reconciliation' => 'date', 'support' => 'due_date', default => 'created_at'
            };
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if (isset($filters['date_to'])) {
            $column = match ($module) {
                'agreements' => 'start_date', 'arrears' => 'due_date', 'clearance' => 'date', 'contracts' => 'date', 'handovers' => 'date', 'installments' => 'due_date', 'payments' => 'payment_date', 'reconciliation' => 'date', 'support' => 'due_date', default => 'created_at'
            };
            $query->whereDate($column, '<=', $filters['date_to']);
        }
        $page = $query->paginate($filters['per_page'] ?? 15)->withQueryString();
        $items = $page->items();
        if ($module === 'arrears') {
            $items = array_map(function (object $row): array {
                $data = (array) $row;
                $data['code'] = RecordCode::for('arrears', $data['id']);
                $attachment = ! empty($data['attachment_path']) ? ['available' => true, 'name' => $data['attachment_name'] ?? null, 'download_url' => route('api.v1.workspace.attachment', ['module' => 'arrears', 'id' => $data['id']])] : null;
                unset($data['attachment_path'], $data['attachment_name']);
                $data['attachment'] = $attachment;

                return $data;
            }, $items);
        }
        if ($module === 'clearance') {
            $items = array_map(fn (object $row): array => $this->clearanceResource((array) $row), $items);
        }
        if ($module === 'contracts') {
            $items = array_map(fn (object $row): array => $this->contractResource((array) $row), $items);
        }
        if ($module === 'handovers') {
            $items = array_map(fn (object $row): array => $this->handoverResource((array) $row), $items);
        }
        if ($module === 'reconciliation') {
            $items = array_map(fn (object $row): array => $this->reconciliationResource((array) $row), $items);
        }
        if ($module === 'support') {
            $items = array_map(fn (object $row): array => $this->supportResource((array) $row), $items);
        }
        if ($module === 'payments') {
            $items = array_map(fn (Payment $payment): array => (new PaymentResource($payment))->toArray($request), $items);
        }
        if ($module === 'installments') {
            $items = array_map(function (Installment $installment): array {
                $data = $installment->toArray();
                $data['code'] = RecordCode::for('installments', $installment->id);

                return $data;
            }, $items);
        }
        if ($module === 'agreements') {
            $items = array_map(function (Lease $lease): array {
                $data = $lease->toArray();
                $data['code'] = RecordCode::for('agreements', $lease->id);

                return $data;
            }, $items);
        }

        return response()->json(['data' => $items, 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()], 'links' => ['first' => $page->url(1), 'last' => $page->url($page->lastPage()), 'prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()]]);
    }

    public function store(Request $request, string $module): JsonResponse
    {
        $this->ensureModule($module);
        $context = $this->context($request, $this->permissionFor($module));
        $agencyId = $context['agency_id'] ?? $request->integer('agency_id');
        $agency = $module === 'contracts' ? null : $this->agency($context, $agencyId);
        $values = match ($module) {
            'agreements' => $request->validate([
                'driver_id' => ['required', 'integer'], 'vehicle_id' => ['required', 'integer'], 'lease_number' => ['required', 'string', 'max:80'], 'name' => ['required', 'string', 'max:150'],
                'plan' => ['required', 'string', 'max:60'], 'frequency' => ['nullable', 'in:Daily,Weekly,Monthly'], 'installment_count' => ['required', 'integer', 'min:1', 'max:3660'],
                'date' => ['nullable', 'date_format:Y-m-d'], 'due' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'delivered_at' => ['nullable', 'date_format:Y-m-d'],
                'total_amount' => ['required', 'numeric', 'gt:0'], 'deposit' => ['nullable', 'numeric', 'min:0'], 'daily_installment' => ['required', 'numeric', 'gt:0'], 'graceDays' => ['nullable', 'integer', 'min:0', 'max:90'], 'method' => ['nullable', 'string', 'max:60'], 'rationale' => ['nullable', 'string', 'max:150'],
                'disclosureVersion' => ['nullable', 'string', 'max:100'], 'disclosureDate' => ['nullable', 'date_format:Y-m-d'], 'feeDisclosure' => ['nullable', 'string', 'max:4000'], 'ownershipTerms' => ['nullable', 'string', 'max:4000'], 'earlySettlement' => ['nullable', 'string', 'max:4000'], 'defaultTerms' => ['nullable', 'string', 'max:4000'], 'notes' => ['nullable', 'string', 'max:2000'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            ]),
            'arrears' => $request->validate(['installment_id' => ['required', 'integer'], 'reason' => ['nullable', 'string', 'max:150'], 'reminder' => ['nullable', 'string', 'max:150'], 'priority' => ['nullable', 'in:Low,Medium,High,Critical'], 'nextContact' => ['nullable', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:2000'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]),
            'clearance' => $request->validate(['name' => ['required', 'string', 'max:150'], 'leaseRef' => ['required', 'integer'], 'vehicleRef' => ['required', 'integer'], 'driverRef' => ['required', 'integer'], 'date' => ['required', 'date_format:Y-m-d'], 'transferDate' => ['nullable', 'date_format:Y-m-d'], 'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'], 'authority' => ['nullable', 'string', 'max:150'], 'certificate' => ['nullable', 'string', 'max:150'], 'checklist' => ['nullable', 'string', 'max:150'], 'notes' => ['nullable', 'string', 'max:700'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]),
            'contracts' => $this->validateContract($request),
            'handovers' => $this->validateHandover($request),
            'reconciliation' => $this->validateReconciliation($request),
            'support' => $this->validateSupport($request),
            'installments' => $request->validate(['leaseRef' => ['required', 'integer'], 'name' => ['required', 'string', 'max:150'], 'sequence' => ['required', 'integer', 'min:1', 'max:3660'], 'amount' => ['required', 'numeric', 'gt:0'], 'due' => ['required', 'date_format:Y-m-d'], 'expectedDate' => ['nullable', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:2000']]),
            'payments' => $request->validate(['leaseRef' => ['nullable', 'integer', 'required_without:saleRef'], 'saleRef' => ['nullable', 'integer', 'required_without:leaseRef'], 'name' => ['required', 'string', 'max:150'], 'payer' => ['nullable', 'string', 'max:150'], 'amount' => ['required', 'numeric', 'gt:0'], 'currency' => ['nullable', 'string', 'size:3'], 'date' => ['required', 'date_format:Y-m-d'], 'settledDate' => ['nullable', 'date_format:Y-m-d'], 'method' => ['nullable', 'string', 'max:60'], 'payment_method' => ['required', 'string', 'max:60'], 'reference' => ['required', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:2000'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]),
            'drivers' => $request->validate(['name' => ['required', 'string', 'max:180'], 'email' => ['required', 'email', 'max:255'], 'contact' => ['required', 'string', 'max:30'], 'region_id' => ['required', 'integer', 'exists:regions,id'], 'address' => ['nullable', 'string', 'max:1000'], 'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Africa/Dar_es_Salaam')->subYears(18)->toDateString()], 'gender' => ['nullable', 'string', 'max:30'], 'identityType' => ['nullable', 'string', 'max:40'], 'license_number' => ['required', 'string', 'max:120'], 'licenceClass' => ['nullable', 'string', 'max:100'], 'license_expires_at' => ['nullable', 'date_format:Y-m-d', 'after:today'], 'verification' => ['nullable', 'in:pending,verified,rejected,Pending,Verified,Rejected'], 'operatingUse' => ['nullable', 'string', 'max:80'], 'operatorPermit' => ['nullable', 'string', 'max:100'], 'permitExpiry' => ['nullable', 'date_format:Y-m-d'], 'district' => ['nullable', 'string', 'max:100'], 'ward' => ['nullable', 'string', 'max:100'], 'emergency_contact_name' => ['nullable', 'string', 'max:180'], 'emergency_contact_phone' => ['nullable', 'string', 'max:30'], 'driving_since' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.today('Africa/Dar_es_Salaam')->toDateString()], 'risk' => ['nullable', 'string', 'max:30'], 'notes' => ['nullable', 'string', 'max:2000'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]),
        };
        if ($module === 'agreements') {
            return $this->storeAgreement($request, $agency, $context, $values);
        }
        if ($module === 'drivers') {
            return $this->storeDriverApplication($request, $agency, $context, $values);
        }
        if ($module === 'arrears') {
            return $this->storeArrears($request, $agency, $context, $values);
        }
        if ($module === 'clearance') {
            return $this->storeClearance($request, $agency, $context, $values);
        }
        if ($module === 'contracts') {
            return $this->storeContract($request, $context, $values);
        }
        if ($module === 'handovers') {
            return $this->storeHandover($request, $agency, $context, $values);
        }
        if ($module === 'reconciliation') {
            return $this->storeReconciliation($request, $agency, $context, $values);
        }
        if ($module === 'support') {
            return $this->storeSupport($request, $agency, $context, $values);
        }
        if ($module === 'installments') {
            return $this->storeInstallment($agency, $context, $values);
        }

        return $this->storePayment($request, $agency, $context, $values);
    }

    public function show(Request $request, string $module, int $id): JsonResponse
    {
        $this->ensureModule($module);
        $context = $this->context($request, $this->permissionFor($module));
        $agencyId = $context['agency_id'] ?? $request->integer('agency_id');
        if ($module === 'drivers' && $request->query('record_type', $request->query('recordType')) === 'application') {
            $application = Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'driver')->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with('agency:id,name')->findOrFail($id);
            $details = $application->details ?? [];
            $attachment = isset($details['attachment_path']) ? ['available' => true, 'name' => $details['attachment_name'] ?? null, 'download_url' => route('api.v1.workspace.attachment', ['module' => 'drivers', 'id' => $application->id, 'record_type' => 'application'])] : null;
            unset($details['attachment_path'], $details['attachment_name']);

            return response()->json(['data' => ['id' => $application->id, 'code' => RecordCode::for('driver-applications', $application->id), 'record_type' => 'application', 'agency_id' => $application->agency_id, 'agency' => $application->agency?->name, 'status' => $application->status, 'details' => $details, 'attachment' => $attachment, 'submitted_at' => $application->submitted_at?->toISOString(), 'review_note' => $application->review_note]]);
        }
        $record = match ($module) {
            'agreements' => Lease::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with(['agency:id,name', 'driver.user:id,name,phone', 'vehicle:id,registration_number,model', 'installments'])->findOrFail($id),
            'arrears' => DB::table('arrears_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->first(),
            'clearance' => DB::table('clearance_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->first(),
            'contracts' => DB::table('agent_contracts')->where('organisation_id', $context['organisation_id'])->where('id', $id)->first(),
            'handovers' => DB::table('handover_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->first(),
            'reconciliation' => DB::table('reconciliation_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->first(),
            'support' => DB::table('support_tickets')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->first(),
            'drivers' => Driver::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with(['agency:id,name', 'user:id,name,email,phone', 'region:id,name'])->findOrFail($id),
            'installments' => Installment::query()->whereHas('lease', fn (Builder $q) => $q->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $a) => $a->where('agency_id', $agencyId)))->with(['lease.driver.user:id,name', 'lease.vehicle:id,registration_number'])->findOrFail($id),
            default => Payment::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with(['lease:id,lease_number', 'invoice:id,invoice_number', 'driver.user:id,name,phone'])->findOrFail($id),
        };
        abort_unless($record, 404);
        if ($module === 'arrears') {
            $record = (array) $record;
            $record['code'] = RecordCode::for('arrears', $record['id']);
            $hasAttachment = ! empty($record['attachment_path']);
            $attachmentName = $record['attachment_name'] ?? null;
            unset($record['attachment_path'], $record['attachment_name']);
            $record['attachment'] = $hasAttachment ? ['available' => true, 'name' => $attachmentName, 'download_url' => route('api.v1.workspace.attachment', ['module' => 'arrears', 'id' => $record['id']])] : null;
            $record['assignee_name'] = $record['assigned_to_user_id']
                ? User::query()->whereKey($record['assigned_to_user_id'])->value('name')
                : null;
            $record['eligible_assignees'] = Membership::query()
                ->where('organisation_id', $record['organisation_id'])
                ->where('agency_id', $record['agency_id'])
                ->where('status', 'active')
                ->whereHas('user', fn (Builder $query) => $query->where('status', 'active'))
                ->whereHas('roles', fn (Builder $query) => $query->where('slug', 'collection-agent'))
                ->with('user:id,name')
                ->get()
                ->map(fn (Membership $membership): array => ['id' => $membership->user_id, 'name' => $membership->user->name])
                ->values();
            $record['installment'] = $record['installment_id']
                ? Installment::query()->whereKey($record['installment_id'])->first(['id', 'installment_number', 'due_date', 'amount', 'status'])
                : null;
        }
        if ($module === 'clearance') {
            return response()->json(['data' => $this->clearanceResource((array) $record)]);
        }
        if ($module === 'contracts') {
            return response()->json(['data' => $this->contractResource((array) $record)]);
        }
        if ($module === 'handovers') {
            return response()->json(['data' => $this->handoverResource((array) $record)]);
        }
        if ($module === 'reconciliation') {
            return response()->json(['data' => $this->reconciliationResource((array) $record)]);
        }
        if ($module === 'support') {
            return response()->json(['data' => $this->supportResource((array) $record)]);
        }
        if ($record instanceof Lease) {
            return response()->json(['data' => (new LeaseResource($record))->resolve($request)]);
        }
        if ($record instanceof Driver) {
            return response()->json(['data' => (new DriverResource($record))->resolve($request)]);
        }
        if ($record instanceof Payment) {
            return response()->json(['data' => (new PaymentResource($record))->resolve($request)]);
        }
        if ($record instanceof Installment) {
            $data = $record->toArray();
            $data['code'] = RecordCode::for('installments', $record->id);

            return response()->json(['data' => $data]);
        }

        return response()->json(['data' => $record]);
    }

    public function driverSupportRequests(Request $request): JsonResponse
    {
        $context = $this->supportContext($request);
        $filters = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $requests = SupportRequest::query()
            ->where('organisation_id', $context['organisation_id'])
            ->with(['driver.agency:id,name', 'driver.user:id,name,phone'])
            ->latest()
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $requests->getCollection()->map(fn (SupportRequest $supportRequest): array => [
                'id' => $supportRequest->id,
                'request_source' => 'driver',
                'code' => RecordCode::for('support-requests', $supportRequest->id),
                'name' => $supportRequest->driver?->user?->name ?? 'Driver',
                'agency_id' => $supportRequest->agency_id,
                'agency' => $supportRequest->driver?->agency?->name,
                'category' => ucfirst($supportRequest->topic),
                'contact' => $supportRequest->driver?->user?->phone,
                'priority' => 'Medium',
                'assignee' => 'Support team',
                'due' => $supportRequest->created_at?->toDateString(),
                'status' => $supportRequest->status === 'closed' ? 'complete' : $supportRequest->status,
            ]),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function showDriverSupportRequest(Request $request, int $id): JsonResponse
    {
        $context = $this->supportContext($request);
        $supportRequest = SupportRequest::query()
            ->where('organisation_id', $context['organisation_id'])
            ->with(['driver.agency:id,name', 'driver.user:id,name,phone'])
            ->findOrFail($id);

        $data = (new SupportRequestResource($supportRequest))->resolve($request);
        $data['driver_name'] = $supportRequest->driver?->user?->name;
        $data['agency'] = $supportRequest->driver?->agency?->name;
        $data['status'] = $supportRequest->status === 'closed' ? 'complete' : $supportRequest->status;

        return response()->json(['data' => $data]);
    }

    public function driverSupportRequestPhoto(Request $request, int $id): StreamedResponse
    {
        $context = $this->supportContext($request);
        $supportRequest = SupportRequest::query()
            ->where('organisation_id', $context['organisation_id'])
            ->findOrFail($id);
        abort_unless($supportRequest->photo_path && Storage::disk('local')->exists($supportRequest->photo_path), 404, 'Support request photo not found.');

        return Storage::disk('local')->download($supportRequest->photo_path);
    }

    public function closeDriverSupportRequest(Request $request, int $id): JsonResponse
    {
        $context = $this->supportContext($request);
        $supportRequest = SupportRequest::query()
            ->where('organisation_id', $context['organisation_id'])
            ->findOrFail($id);
        abort_unless($supportRequest->status === 'open', 409, 'This support request is already closed.');
        $supportRequest->update(['status' => 'closed']);
        $data = (new SupportRequestResource($supportRequest))->resolve($request);
        $data['status'] = 'complete';

        return response()->json(['message' => 'Support request closed.', 'data' => $data]);
    }

    public function update(Request $request, string $module, int $id): JsonResponse
    {
        $this->ensureModule($module);
        $context = $this->context($request, $this->permissionFor($module));
        $agencyId = $context['agency_id'] ?? $request->integer('agency_id');
        $agency = $agencyId ? $this->agency($context, $agencyId) : null;
        $updated = match ($module) {
            'agreements' => $this->updateAgreement($request, $context, $agency, $id),
            'arrears' => $this->updateArrears($request, $context, $agency, $id),
            'clearance' => $this->updateClearance($request, $context, $agency, $id),
            'contracts' => $this->updateContract($request, $context, $id),
            'handovers' => $this->updateHandover($request, $context, $agency, $id),
            'reconciliation' => $this->updateReconciliation($request, $context, $agency, $id),
            'support' => $this->updateSupport($request, $context, $agency, $id),
            'drivers' => $this->updateDriver($request, $context, $agency, $id),
            'installments' => $this->updateInstallment($request, $context, $agency, $id),
            'payments' => $this->updatePayment($request, $context, $agency, $id),
        };

        return response()->json(['message' => ucfirst($module).' record updated.', 'data' => $updated]);
    }

    private function updateAgreement(Request $request, array $context, ?Agency $agency, int $id): Lease
    {
        $lease = Lease::query()->where('organisation_id', $context['organisation_id'])->when($agency, fn (Builder $q) => $q->where('agency_id', $agency->id))->findOrFail($id);
        abort_unless($lease->status === 'active', 409, 'Only active agreements can be edited.');
        $values = $request->validate(['name' => ['sometimes', 'string', 'max:150'], 'plan' => ['sometimes', 'string', 'max:60'], 'frequency' => ['sometimes', 'string', 'max:30'], 'deposit' => ['sometimes', 'numeric', 'min:0'], 'graceDays' => ['sometimes', 'integer', 'min:0', 'max:90'], 'method' => ['sometimes', 'nullable', 'string', 'max:60'], 'rationale' => ['sometimes', 'nullable', 'string', 'max:150'], 'disclosureVersion' => ['sometimes', 'nullable', 'string', 'max:100'], 'disclosureDate' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'feeDisclosure' => ['sometimes', 'nullable', 'string', 'max:4000'], 'ownershipTerms' => ['sometimes', 'nullable', 'string', 'max:4000'], 'earlySettlement' => ['sometimes', 'nullable', 'string', 'max:4000'], 'defaultTerms' => ['sometimes', 'nullable', 'string', 'max:4000'], 'notes' => ['sometimes', 'nullable', 'string', 'max:2000'], 'attachment' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]);
        $map = ['graceDays' => 'grace_days', 'disclosureVersion' => 'disclosure_version', 'disclosureDate' => 'disclosure_date', 'feeDisclosure' => 'fee_disclosure', 'ownershipTerms' => 'ownership_terms', 'earlySettlement' => 'early_settlement', 'defaultTerms' => 'default_terms'];
        unset($values['attachment']);
        $lease->update(collect($values)->mapWithKeys(fn ($value, $key) => [$map[$key] ?? $key => $value])->all());
        if ($request->file('attachment')) {
            $oldPath = $lease->attachment_path;
            $lease->update(['attachment_path' => $request->file('attachment')->store('agreement-documents', 'local'), 'attachment_name' => $request->file('attachment')->getClientOriginalName()]);
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return $lease->fresh();
    }

    private function updateArrears(Request $request, array $context, ?Agency $agency, int $id): object
    {
        $row = DB::table('arrears_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
        abort_unless($row, 404);
        abort_if($row->status === 'complete', 409, 'Completed arrears records cannot be edited.');
        $values = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:150'], 'reminder' => ['sometimes', 'nullable', 'string', 'max:150'], 'priority' => ['sometimes', 'in:Low,Medium,High,Critical'], 'nextContact' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'notes' => ['sometimes', 'nullable', 'string', 'max:2000'], 'attachment' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]);
        $map = ['nextContact' => 'next_contact'];
        unset($values['attachment']);
        DB::table('arrears_records')->where('id', $id)->update(collect($values)->mapWithKeys(fn ($value, $key) => [$map[$key] ?? $key => $value])->put('updated_at', now())->all());
        if ($request->file('attachment')) {
            $oldPath = $row->attachment_path;
            DB::table('arrears_records')->where('id', $id)->update(['attachment_path' => $request->file('attachment')->store('arrears-documents', 'local'), 'attachment_name' => $request->file('attachment')->getClientOriginalName(), 'updated_at' => now()]);
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $record = (array) DB::table('arrears_records')->find($id);
        $attachment = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'] ?? null, 'download_url' => route('api.v1.workspace.attachment', ['module' => 'arrears', 'id' => $id])] : null;
        unset($record['attachment_path'], $record['attachment_name']);
        $record['attachment'] = $attachment;

        return (object) $record;
    }

    private function updateClearance(Request $request, array $context, ?Agency $agency, int $id): array
    {
        $values = $request->validate(['name' => ['required', 'string', 'max:150'], 'leaseRef' => ['required', 'integer'], 'vehicleRef' => ['required', 'integer'], 'driverRef' => ['required', 'integer'], 'date' => ['required', 'date_format:Y-m-d'], 'transferDate' => ['nullable', 'date_format:Y-m-d'], 'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'], 'authority' => ['nullable', 'string', 'max:150'], 'certificate' => ['nullable', 'string', 'max:150'], 'checklist' => ['nullable', 'string', 'max:150'], 'notes' => ['nullable', 'string', 'max:700'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]);
        $record = DB::table('clearance_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
        abort_unless($record, 404);
        abort_unless($record->status === 'review', 409, 'Only clearance records in review can be edited.');
        $lease = $this->clearanceLease($context, $agency, $values);
        $file = $request->file('attachment');
        $path = $record->attachment_path;
        $attachmentName = $record->attachment_name;
        if ($file) {
            $path = $file->store('clearance-documents', 'local');
            $attachmentName = $file->getClientOriginalName();
        }
        DB::table('clearance_records')->where('id', $id)->update([
            'lease_id' => $lease->id, 'vehicle_id' => $lease->vehicle_id, 'driver_id' => $lease->driver_id,
            'name' => $values['name'], 'date' => $values['date'], 'transfer_date' => $values['transferDate'] ?? null, 'amount' => $values['amount'],
            'authority' => $values['authority'] ?? null, 'certificate' => $values['certificate'] ?? null, 'checklist' => $values['checklist'] ?? null,
            'notes' => $values['notes'] ?? null, 'attachment_path' => $path, 'attachment_name' => $attachmentName, 'updated_at' => now(),
        ]);
        if ($file && $record->attachment_path) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        return $this->clearanceResource((array) DB::table('clearance_records')->find($id));
    }

    private function clearanceLease(array $context, Agency $agency, array $values): Lease
    {
        $lease = Lease::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->with('installments')->findOrFail($values['leaseRef']);
        abort_unless((int) $lease->vehicle_id === (int) $values['vehicleRef'] && (int) $lease->driver_id === (int) $values['driverRef'], 422, 'Vehicle and driver must match the selected lease agreement.');
        abort_unless($lease->status === 'active' || $lease->status === 'completed', 409, 'Clearance requires an active or completed lease.');

        return $lease;
    }

    private function storeClearance(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        $lease = $this->clearanceLease($context, $agency, $values);
        $id = DB::table('clearance_records')->insertGetId([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'lease_id' => $lease->id,
            'vehicle_id' => $lease->vehicle_id, 'driver_id' => $lease->driver_id, 'created_by_user_id' => $request->user()->id,
            'code' => RecordCode::for('clearance', (int) DB::table('clearance_records')->max('id') + 1),
            'name' => $values['name'], 'date' => $values['date'], 'transfer_date' => $values['transferDate'] ?? null, 'amount' => $values['amount'],
            'authority' => $values['authority'] ?? null, 'certificate' => $values['certificate'] ?? null, 'checklist' => $values['checklist'] ?? null,
            'notes' => $values['notes'] ?? null, 'attachment_path' => $request->file('attachment')?->store('clearance-documents', 'local'),
            'attachment_name' => $request->file('attachment')?->getClientOriginalName(), 'status' => 'review',
            'audit' => json_encode([['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'clearance.submitted', 'before' => '—', 'after' => 'review', 'notes' => $values['notes'] ?? 'Pending clearance approval']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Clearance record created.', 'data' => $this->clearanceResource((array) DB::table('clearance_records')->find($id))], 201);
    }

    private function clearanceResource(array $record): array
    {
        $record['code'] = RecordCode::for('clearance', $record['id']);
        $record['audit'] = json_decode($record['audit'] ?? '[]', true) ?: [];
        $record['lease'] = Lease::query()->whereKey($record['lease_id'])->with(['driver.user:id,name', 'vehicle:id,registration_number,model'])->first(['id', 'lease_number', 'driver_id', 'vehicle_id']);
        $record['lease_code'] = $record['lease']?->lease_number;
        $record['vehicle'] = $record['lease']?->vehicle ? trim($record['lease']->vehicle->registration_number.' · '.($record['lease']->vehicle->model ?? '')) : null;
        $record['driver'] = $record['lease']?->driver?->user?->name;
        $record['attachment'] = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'], 'download_url' => route('api.v1.workspace.attachment', ['module' => 'clearance', 'id' => $record['id']])] : null;
        unset($record['attachment_path'], $record['attachment_name'], $record['lease']);

        return $record;
    }

    private function validateContract(Request $request): array
    {
        return $request->validate(['agentRef' => ['required', 'integer'], 'name' => ['required', 'string', 'max:150'], 'version' => ['nullable', 'string', 'max:150'], 'date' => ['required', 'date_format:Y-m-d'], 'due' => ['required', 'date_format:Y-m-d', 'after_or_equal:date'], 'notes' => ['nullable', 'string', 'max:700'], 'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]);
    }

    private function storeContract(Request $request, array $context, array $values): JsonResponse
    {
        $application = Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'agent')->findOrFail($values['agentRef']);
        $id = DB::table('agent_contracts')->insertGetId([
            'organisation_id' => $context['organisation_id'], 'application_id' => $application->id, 'agency_id' => $application->agency_id,
            'created_by_user_id' => $request->user()->id, 'code' => RecordCode::for('contracts', (int) DB::table('agent_contracts')->max('id') + 1),
            'name' => $values['name'], 'version' => $values['version'] ?? null, 'date' => $values['date'], 'due_date' => $values['due'],
            'notes' => $values['notes'] ?? null, 'attachment_path' => $request->file('attachment')?->store('agent-contracts', 'local'),
            'attachment_name' => $request->file('attachment')?->getClientOriginalName(), 'status' => 'draft',
            'audit' => json_encode([['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'contract.created', 'before' => '—', 'after' => 'draft', 'notes' => $values['notes'] ?? null]]), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Agent contract created.', 'data' => $this->contractResource((array) DB::table('agent_contracts')->find($id))], 201);
    }

    private function updateContract(Request $request, array $context, int $id): array
    {
        $values = $this->validateContract($request);
        $record = DB::table('agent_contracts')->where('organisation_id', $context['organisation_id'])->find($id);
        abort_unless($record, 404);
        abort_unless(in_array($record->status, ['draft', 'review'], true), 409, 'Approved contracts cannot be edited.');
        $application = Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'agent')->findOrFail($values['agentRef']);
        $file = $request->file('attachment');
        $attachmentPath = $file ? $file->store('agent-contracts', 'local') : $record->attachment_path;
        $attachmentName = $file?->getClientOriginalName() ?? $record->attachment_name;
        $audit = json_decode($record->audit ?? '[]', true) ?: [];
        $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'contract.updated', 'before' => $record->status, 'after' => $record->status, 'notes' => $values['notes'] ?? null];
        DB::table('agent_contracts')->where('id', $id)->update([
            'application_id' => $application->id, 'agency_id' => $application->agency_id, 'name' => $values['name'], 'version' => $values['version'] ?? null,
            'date' => $values['date'], 'due_date' => $values['due'], 'notes' => $values['notes'] ?? null, 'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName, 'audit' => json_encode($audit), 'updated_at' => now(),
        ]);
        if ($file && $record->attachment_path) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        return $this->contractResource((array) DB::table('agent_contracts')->find($id));
    }

    private function contractResource(array $record): array
    {
        $record['code'] = RecordCode::for('contracts', $record['id']);
        $application = Application::query()->whereKey($record['application_id'])->with('agency:id,name')->first();
        $details = $application?->details ?? [];
        $record['agent_application'] = ['id' => $application?->id, 'name' => $details['name'] ?? null, 'email' => $details['email'] ?? null, 'agency_id' => $application?->agency_id, 'agency_name' => $application?->agency?->name];
        $record['region'] = $details['region'] ?? null;
        $record['due'] = $record['due_date'];
        $record['attachment'] = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'], 'download_url' => route('api.v1.workspace.attachment', ['module' => 'contracts', 'id' => $record['id']])] : null;
        $record['audit'] = json_decode($record['audit'] ?? '[]', true) ?: [];
        unset($record['attachment_path'], $record['attachment_name']);

        return $record;
    }

    private function validateHandover(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'], 'leaseRef' => ['required', 'integer'], 'vehicleRef' => ['required', 'integer'], 'driverRef' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'], 'site' => ['nullable', 'string', 'max:150'], 'receiver' => ['nullable', 'string', 'max:150'],
            'condition' => ['nullable', 'in:New,Good,Inspection required'], 'odometer' => ['nullable', 'integer', 'min:0'], 'battery' => ['nullable', 'integer', 'min:0', 'max:100'],
            'keys' => ['nullable', 'integer', 'min:0', 'max:10'], 'charger' => ['nullable', 'string', 'max:150'], 'checklist' => ['nullable', 'string', 'max:150'], 'notes' => ['nullable', 'string', 'max:700'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'], 'gallery' => ['sometimes', 'array', 'max:20'], 'gallery.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function storeHandover(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        $lease = Lease::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->with(['vehicle', 'driver'])->findOrFail($values['leaseRef']);
        abort_unless(in_array($lease->status, ['approved', 'active'], true), 409, 'The lease must be approved before vehicle handover can be recorded.');
        abort_unless((int) $lease->vehicle_id === (int) $values['vehicleRef'] && (int) $lease->driver_id === (int) $values['driverRef'], 422, 'Vehicle and driver must match the selected lease agreement.');
        $gallery = collect($request->file('gallery', []))->map(fn ($file): array => ['path' => $file->store('handover-gallery', 'local'), 'name' => $file->getClientOriginalName()])->values()->all();
        $id = DB::table('handover_records')->insertGetId([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'lease_id' => $lease->id, 'vehicle_id' => $lease->vehicle_id, 'driver_id' => $lease->driver_id,
            'created_by_user_id' => $request->user()->id, 'code' => RecordCode::for('handovers', (int) DB::table('handover_records')->max('id') + 1),
            'name' => $values['name'], 'date' => $values['date'], 'site' => $values['site'] ?? null, 'receiver' => $values['receiver'] ?? null,
            'condition' => $values['condition'] ?? 'New', 'odometer' => $values['odometer'] ?? 0, 'battery' => $values['battery'] ?? 100, 'keys' => $values['keys'] ?? 0,
            'charger' => $values['charger'] ?? null, 'checklist' => $values['checklist'] ?? null, 'notes' => $values['notes'] ?? null,
            'attachment_path' => $request->file('attachment')?->store('handover-documents', 'local'), 'attachment_name' => $request->file('attachment')?->getClientOriginalName(),
            'gallery' => json_encode($gallery), 'status' => 'draft',
            'audit' => json_encode([['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'handover.created', 'before' => '—', 'after' => 'draft', 'notes' => $values['notes'] ?? null]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Vehicle handover created.', 'data' => $this->handoverResource((array) DB::table('handover_records')->find($id))], 201);
    }

    private function updateHandover(Request $request, array $context, ?Agency $agency, int $id): array
    {
        $values = $this->validateHandover($request);
        $record = DB::table('handover_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
        abort_unless($record, 404);
        abort_if($record->status === 'complete', 409, 'Completed handovers cannot be edited.');
        abort_unless($agency, 422, 'agency_id is required for a superadmin request.');
        $lease = Lease::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->findOrFail($values['leaseRef']);
        abort_unless(in_array($lease->status, ['approved', 'active'], true), 409, 'The lease must be approved before vehicle handover can be recorded.');
        abort_unless((int) $lease->vehicle_id === (int) $values['vehicleRef'] && (int) $lease->driver_id === (int) $values['driverRef'], 422, 'Vehicle and driver must match the selected lease agreement.');
        $file = $request->file('attachment');
        $gallery = json_decode($record->gallery ?? '[]', true) ?: [];
        foreach ($request->file('gallery', []) as $image) {
            $gallery[] = ['path' => $image->store('handover-gallery', 'local'), 'name' => $image->getClientOriginalName()];
        }
        $audit = json_decode($record->audit ?? '[]', true) ?: [];
        $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'handover.updated', 'before' => $record->status, 'after' => $record->status, 'notes' => $values['notes'] ?? null];
        DB::table('handover_records')->where('id', $id)->update([
            'lease_id' => $lease->id, 'vehicle_id' => $lease->vehicle_id, 'driver_id' => $lease->driver_id, 'name' => $values['name'], 'date' => $values['date'],
            'site' => $values['site'] ?? null, 'receiver' => $values['receiver'] ?? null, 'condition' => $values['condition'] ?? 'New', 'odometer' => $values['odometer'] ?? 0,
            'battery' => $values['battery'] ?? 100, 'keys' => $values['keys'] ?? 0, 'charger' => $values['charger'] ?? null, 'checklist' => $values['checklist'] ?? null,
            'notes' => $values['notes'] ?? null, 'attachment_path' => $file ? $file->store('handover-documents', 'local') : $record->attachment_path,
            'attachment_name' => $file?->getClientOriginalName() ?? $record->attachment_name, 'gallery' => json_encode($gallery), 'audit' => json_encode($audit), 'updated_at' => now(),
        ]);
        if ($file && $record->attachment_path) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        return $this->handoverResource((array) DB::table('handover_records')->find($id));
    }

    private function handoverResource(array $record): array
    {
        $record['code'] = RecordCode::for('handovers', $record['id']);
        $lease = Lease::query()->whereKey($record['lease_id'])->with(['agency.region:id,name', 'driver.user:id,name', 'vehicle:id,registration_number,model'])->first(['id', 'lease_number', 'agency_id', 'driver_id', 'vehicle_id']);
        $record['lease_code'] = $lease?->lease_number;
        $record['vehicle'] = $lease?->vehicle ? trim($lease->vehicle->registration_number.' · '.($lease->vehicle->model ?? '')) : null;
        $record['driver'] = $lease?->driver?->user?->name;
        $record['region'] = $lease?->agency?->region?->name;
        $record['attachment'] = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'], 'download_url' => route('api.v1.workspace.attachment', ['module' => 'handovers', 'id' => $record['id']])] : null;
        $gallery = json_decode($record['gallery'] ?? '[]', true) ?: [];
        $record['gallery'] = array_map(fn (array $image, int $index): array => ['name' => $image['name'] ?? null, 'download_url' => route('api.v1.workspace.attachment', ['module' => 'handovers', 'id' => $record['id'], 'gallery_index' => $index])], $gallery, array_keys($gallery));
        $record['audit'] = json_decode($record['audit'] ?? '[]', true) ?: [];
        unset($record['attachment_path'], $record['attachment_name']);

        return $record;
    }

    private function validateReconciliation(Request $request): array
    {
        return $request->validate([
            'paymentRef' => ['required', 'integer'], 'name' => ['required', 'string', 'max:150'], 'statement' => ['required', 'string', 'max:100'],
            'settlementDate' => ['nullable', 'date_format:Y-m-d'], 'channel' => ['required', 'in:M-Pesa,Airtel Money,Mixx by Yas,Bank Transfer'],
            'method' => ['nullable', 'string', 'max:150'], 'reference' => ['required', 'string', 'max:150'], 'date' => ['nullable', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'], 'fee' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'variance' => ['nullable', 'numeric', 'min:-999999999', 'max:999999999'], 'notes' => ['nullable', 'string', 'max:700'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);
    }

    private function storeReconciliation(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        $payment = Payment::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->findOrFail($values['paymentRef']);
        $id = DB::table('reconciliation_records')->insertGetId([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'payment_id' => $payment->id, 'created_by_user_id' => $request->user()->id,
            'code' => RecordCode::for('reconciliation', (int) DB::table('reconciliation_records')->max('id') + 1),
            'name' => $values['name'], 'statement' => $values['statement'], 'settlement_date' => $values['settlementDate'] ?? null,
            'payment_channel' => $values['channel'], 'payment_method' => $values['method'] ?? null, 'external_reference' => $values['reference'],
            'date' => $values['date'] ?? today(), 'amount' => $values['amount'], 'fee' => $values['fee'] ?? 0, 'variance' => $values['variance'] ?? 0,
            'notes' => $values['notes'] ?? null, 'attachment_path' => $request->file('attachment')?->store('reconciliation-documents', 'local'),
            'attachment_name' => $request->file('attachment')?->getClientOriginalName(), 'status' => 'review',
            'audit' => json_encode([['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'reconciliation.created', 'before' => '—', 'after' => 'review', 'notes' => $values['notes'] ?? null]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Reconciliation record created.', 'data' => $this->reconciliationResource((array) DB::table('reconciliation_records')->find($id))], 201);
    }

    private function updateReconciliation(Request $request, array $context, ?Agency $agency, int $id): array
    {
        $values = $this->validateReconciliation($request);
        $record = DB::table('reconciliation_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
        abort_unless($record, 404);
        abort_if($record->status === 'matched', 409, 'Matched reconciliation records cannot be edited.');
        abort_unless($agency, 422, 'agency_id is required for a superadmin request.');
        $payment = Payment::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->findOrFail($values['paymentRef']);
        $file = $request->file('attachment');
        $audit = json_decode($record->audit ?? '[]', true) ?: [];
        $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'reconciliation.updated', 'before' => $record->status, 'after' => $record->status, 'notes' => $values['notes'] ?? null];
        DB::table('reconciliation_records')->where('id', $id)->update([
            'payment_id' => $payment->id, 'name' => $values['name'], 'statement' => $values['statement'], 'settlement_date' => $values['settlementDate'] ?? null,
            'payment_channel' => $values['channel'], 'payment_method' => $values['method'] ?? null, 'external_reference' => $values['reference'],
            'date' => $values['date'] ?? today(), 'amount' => $values['amount'], 'fee' => $values['fee'] ?? 0, 'variance' => $values['variance'] ?? 0,
            'notes' => $values['notes'] ?? null, 'attachment_path' => $file ? $file->store('reconciliation-documents', 'local') : $record->attachment_path,
            'attachment_name' => $file?->getClientOriginalName() ?? $record->attachment_name, 'audit' => json_encode($audit), 'updated_at' => now(),
        ]);
        if ($file && $record->attachment_path) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        return $this->reconciliationResource((array) DB::table('reconciliation_records')->find($id));
    }

    private function reconciliationResource(array $record): array
    {
        $record['code'] = RecordCode::for('reconciliation', $record['id']);
        $payment = Payment::query()->whereKey($record['payment_id'])->with(['agency.region:id,name'])->first();
        $record['payment'] = $payment ? ['id' => $payment->id, 'reference' => $payment->reference, 'amount' => $payment->amount, 'status' => $payment->status] : null;
        $record['pay_code'] = $payment ? RecordCode::for('payments', $payment->id) : null;
        $record['region'] = $payment?->agency?->region?->name;
        $record['statement_reference'] = $record['statement'];
        $record['channel'] = $record['payment_channel'];
        $record['method'] = $record['payment_method'];
        $record['reference'] = $record['external_reference'];
        $record['settlementDate'] = $record['settlement_date'];
        $record['attachment'] = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'], 'download_url' => route('api.v1.workspace.attachment', ['module' => 'reconciliation', 'id' => $record['id']])] : null;
        $record['audit'] = json_decode($record['audit'] ?? '[]', true) ?: [];
        unset($record['attachment_path'], $record['attachment_name']);

        return $record;
    }

    private function validateSupport(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'], 'category_id' => ['required', 'integer', 'exists:support_categories,id'],
            'contact' => ['required', 'string', 'max:30'], 'due' => ['required', 'date_format:Y-m-d'],
            'priority' => ['nullable', 'in:Low,Medium,High,Critical'], 'source' => ['nullable', 'string', 'max:150'],
            'assignee' => ['nullable', 'string', 'max:150'], 'response' => ['nullable', 'string', 'max:700'],
            'resolvedDate' => ['nullable', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:700'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);
    }

    private function storeSupport(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        abort_unless(DB::table('support_categories')->where('id', $values['category_id'])->where('active', true)->exists(), 422, 'Select an active support category.');
        $id = DB::table('support_tickets')->insertGetId([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'category_id' => $values['category_id'],
            'created_by_user_id' => $request->user()->id, 'code' => RecordCode::for('support', (int) DB::table('support_tickets')->max('id') + 1),
            'name' => $values['name'], 'contact' => $values['contact'], 'due_date' => $values['due'], 'priority' => $values['priority'] ?? 'Medium',
            'source' => $values['source'] ?? null, 'assignee' => $values['assignee'] ?? null, 'response' => $values['response'] ?? null,
            'resolved_date' => $values['resolvedDate'] ?? null, 'notes' => $values['notes'] ?? null,
            'attachment_path' => $request->file('attachment')?->store('support-documents', 'local'),
            'attachment_name' => $request->file('attachment')?->getClientOriginalName(), 'status' => 'open',
            'audit' => json_encode([['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'support.opened', 'before' => '—', 'after' => 'open', 'notes' => $values['notes'] ?? null]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Support ticket created.', 'data' => $this->supportResource((array) DB::table('support_tickets')->find($id))], 201);
    }

    private function updateSupport(Request $request, array $context, ?Agency $agency, int $id): array
    {
        $values = $this->validateSupport($request);
        $record = DB::table('support_tickets')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
        abort_unless($record, 404);
        abort_if($record->status === 'complete', 409, 'Completed support tickets cannot be edited.');
        abort_unless(DB::table('support_categories')->where('id', $values['category_id'])->where('active', true)->exists(), 422, 'Select an active support category.');
        $file = $request->file('attachment');
        $audit = json_decode($record->audit ?? '[]', true) ?: [];
        $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'support.updated', 'before' => $record->status, 'after' => $record->status, 'notes' => $values['notes'] ?? null];
        DB::table('support_tickets')->where('id', $id)->update([
            'category_id' => $values['category_id'], 'name' => $values['name'], 'contact' => $values['contact'], 'due_date' => $values['due'],
            'priority' => $values['priority'] ?? 'Medium', 'source' => $values['source'] ?? null, 'assignee' => $values['assignee'] ?? null,
            'response' => $values['response'] ?? null, 'resolved_date' => $values['resolvedDate'] ?? null, 'notes' => $values['notes'] ?? null,
            'attachment_path' => $file ? $file->store('support-documents', 'local') : $record->attachment_path,
            'attachment_name' => $file?->getClientOriginalName() ?? $record->attachment_name, 'audit' => json_encode($audit), 'updated_at' => now(),
        ]);
        if ($file && $record->attachment_path) {
            Storage::disk('local')->delete($record->attachment_path);
        }

        if (! empty($values['assignee']) && $values['assignee'] !== $record->assignee) {
            $assigneeUser = User::query()->where('name', $values['assignee'])->where('status', 'active')->first();
            if ($assigneeUser) {
                NotificationDispatcher::send('support_assigned', (int) $context['organisation_id'], [
                    'assignee_name' => $assigneeUser->name,
                    'ticket_code' => $record->code ?: RecordCode::for('support', $id),
                    'ticket_name' => $values['name'],
                ], [
                    'users' => [$assigneeUser],
                ]);
            }
        }

        return $this->supportResource((array) DB::table('support_tickets')->find($id));
    }

    private function supportResource(array $record): array
    {
        $record['code'] = RecordCode::for('support', $record['id']);
        $record['category'] = DB::table('support_categories')->where('id', $record['category_id'])->value('name');
        $record['due'] = $record['due_date'];
        $record['resolvedDate'] = $record['resolved_date'];
        $record['attachment'] = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'], 'download_url' => route('api.v1.workspace.attachment', ['module' => 'support', 'id' => $record['id']])] : null;
        $record['audit'] = json_decode($record['audit'] ?? '[]', true) ?: [];
        unset($record['attachment_path'], $record['attachment_name']);

        return $record;
    }

    private function updateDriver(Request $request, array $context, ?Agency $agency, int $id): Driver
    {
        $driver = Driver::query()->where('organisation_id', $context['organisation_id'])->when($agency, fn (Builder $q) => $q->where('agency_id', $agency->id))->with('user')->findOrFail($id);
        $values = $request->validate(['name' => ['sometimes', 'string', 'max:180'], 'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($driver->user_id)], 'contact' => ['sometimes', 'string', 'max:30'], 'region_id' => ['sometimes', 'integer', 'exists:regions,id'], 'address' => ['sometimes', 'nullable', 'string', 'max:1000'], 'date_of_birth' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:'.now('Africa/Dar_es_Salaam')->subYears(18)->toDateString()], 'gender' => ['sometimes', 'nullable', 'string', 'max:30'], 'identityType' => ['sometimes', 'nullable', 'string', 'max:40'], 'licenceClass' => ['sometimes', 'nullable', 'string', 'max:100'], 'operatingUse' => ['sometimes', 'nullable', 'string', 'max:80'], 'operatorPermit' => ['sometimes', 'nullable', 'string', 'max:100'], 'permitExpiry' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'district' => ['sometimes', 'nullable', 'string', 'max:100'], 'ward' => ['sometimes', 'nullable', 'string', 'max:100'], 'license_number' => ['sometimes', 'string', 'max:120'], 'license_expires_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:180'], 'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'], 'driving_since' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.today('Africa/Dar_es_Salaam')->toDateString()], 'risk' => ['sometimes', 'nullable', 'string', 'max:30'], 'verification' => ['sometimes', 'in:pending,verified,rejected,Pending,Verified,Rejected'], 'notes' => ['sometimes', 'nullable', 'string', 'max:2000'], 'attachment' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]);
        if ($driver->user) {
            $driver->user->update(array_filter(['name' => $values['name'] ?? null, 'email' => isset($values['email']) ? mb_strtolower($values['email']) : null, 'phone' => isset($values['contact']) ? $this->normalizeTanzaniaPhone($values['contact']) : null], fn ($value) => $value !== null));
        }
        $map = ['identityType' => 'identity_type', 'licenceClass' => 'licence_class', 'operatingUse' => 'operating_use', 'operatorPermit' => 'operator_permit', 'permitExpiry' => 'permit_expiry', 'risk' => 'risk_level', 'verification' => 'verification_status'];
        unset($values['name'], $values['email'], $values['contact'], $values['attachment']);
        if (isset($values['verification'])) {
            $values['verification'] = mb_strtolower($values['verification']);
        }
        $driver->update(collect($values)->mapWithKeys(fn ($value, $key) => [$map[$key] ?? $key => $value])->all());
        if ($request->file('attachment')) {
            $oldPath = $driver->license_document_path;
            $driver->update(['license_document_path' => $request->file('attachment')->store('driver-licenses', 'local'), 'license_document_name' => $request->file('attachment')->getClientOriginalName()]);
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return $driver->fresh(['agency:id,name', 'user:id,name,email,phone', 'region:id,name']);
    }

    private function updateInstallment(Request $request, array $context, ?Agency $agency, int $id): Installment
    {
        $installment = Installment::query()->whereHas('lease', fn (Builder $q) => $q->where('organisation_id', $context['organisation_id'])->when($agency, fn (Builder $a) => $a->where('agency_id', $agency->id)))->findOrFail($id);
        abort_unless($installment->status === 'due', 409, 'Paid installments cannot be edited.');
        $values = $request->validate(['name' => ['sometimes', 'string', 'max:150'], 'amount' => ['sometimes', 'numeric', 'gt:0'], 'due' => ['sometimes', 'date_format:Y-m-d'], 'expectedDate' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'notes' => ['sometimes', 'nullable', 'string', 'max:2000']]);
        $map = ['due' => 'due_date', 'expectedDate' => 'expected_date'];
        $installment->update(collect($values)->mapWithKeys(fn ($value, $key) => [$map[$key] ?? $key => $value])->all());

        return $installment->fresh();
    }

    private function updatePayment(Request $request, array $context, ?Agency $agency, int $id): Payment
    {
        $payment = Payment::query()->where('organisation_id', $context['organisation_id'])->when($agency, fn (Builder $q) => $q->where('agency_id', $agency->id))->findOrFail($id);
        abort_unless(in_array($payment->status, ['pending', 'received'], true), 409, 'Reviewed payments cannot be edited.');
        $values = $request->validate(['name' => ['sometimes', 'string', 'max:150'], 'payer' => ['sometimes', 'nullable', 'string', 'max:150'], 'amount' => ['sometimes', 'numeric', 'gt:0'], 'currency' => ['sometimes', 'string', 'size:3'], 'date' => ['sometimes', 'date_format:Y-m-d'], 'settledDate' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'method' => ['sometimes', 'nullable', 'string', 'max:60'], 'payment_method' => ['sometimes', 'string', 'max:60'], 'reference' => ['sometimes', 'string', 'max:120'], 'notes' => ['sometimes', 'nullable', 'string', 'max:2000'], 'attachment' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048']]);
        $map = ['date' => 'payment_date', 'settledDate' => 'settled_date'];
        unset($values['attachment']);
        $payment->update(collect($values)->mapWithKeys(fn ($value, $key) => [$map[$key] ?? $key => $value])->all());
        if ($request->file('attachment')) {
            $oldPath = $payment->attachment_path;
            $payment->update(['attachment_path' => $request->file('attachment')->store('payment-documents', 'local'), 'attachment_name' => $request->file('attachment')->getClientOriginalName()]);
            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return $payment->fresh();
    }

    public function status(Request $request, string $module, int $id, PesapalClient $pesapal): JsonResponse
    {
        $this->ensureModule($module);
        $context = $this->context($request, $this->permissionFor($module));
        $values = $request->validate(['action' => ['required', 'string', 'max:30'], 'note' => ['nullable', 'string', 'max:2000'], 'agency_id' => ['sometimes', 'integer'], 'assigned_to_user_id' => ['required_if:action,assigned', 'integer']]);
        $agencyId = $context['agency_id'] ?? ($values['agency_id'] ?? null);
        $agency = $agencyId ? $this->agency($context, $agencyId) : null;

        if ($module === 'drivers') {
            $application = Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'driver')->when($agency, fn (Builder $q) => $q->where('agency_id', $agency->id))->findOrFail($id);
            $controller = app(DriverApplicationController::class);
            $response = match ($values['action']) {
                'approve' => $context['superadmin'] ? $controller->approveForSuperadmin($request, $application) : $controller->approveForAgency($request, $application),
                'reject' => $context['superadmin'] ? $controller->rejectForSuperadmin($request, $application) : $controller->rejectForAgency($request, $application),
                'review' => $this->submitApplicationForReview($application),
                default => throw new HttpException(422, 'Unsupported driver application action.'),
            };

            return $response;
        }
        if ($module === 'arrears') {
            $record = DB::table('arrears_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
            abort_unless($record, 404);
            $next = match ($values['action']) {
                'assigned' => 'assigned', 'complete' => 'complete', default => throw new HttpException(422, 'Unsupported arrears action.')
            };
            abort_if($record->status === 'complete', 409, 'Completed arrears records cannot be changed.');
            if ($next === 'complete' && $record->installment_id) {
                $installmentStatus = Installment::query()->whereKey($record->installment_id)->value('status');
                abort_unless($installmentStatus === 'paid', 409, 'The linked overdue installment must be paid before completing this arrears case.');
            }
            $update = ['status' => $next, 'updated_at' => now()];
            if ($next === 'assigned') {
                $assignee = Membership::query()
                    ->where('organisation_id', $context['organisation_id'])
                    ->where('agency_id', $record->agency_id)
                    ->where('status', 'active')
                    ->where('user_id', $values['assigned_to_user_id'])
                    ->whereHas('user', fn (Builder $query) => $query->where('status', 'active'))
                    ->whereHas('roles', fn (Builder $query) => $query->where('slug', 'collection-agent'))
                    ->exists();
                abort_unless($assignee, 422, 'Select an active collector from this agency.');
                $update['assigned_to_user_id'] = $values['assigned_to_user_id'];
            }
            DB::table('arrears_records')->where('id', $id)->update($update);

            $updatedRecord = (array) DB::table('arrears_records')->find($id);
            $updatedRecord['assignee_name'] = $updatedRecord['assigned_to_user_id']
                ? User::query()->whereKey($updatedRecord['assigned_to_user_id'])->value('name')
                : null;

            return response()->json(['message' => 'Arrears status updated.', 'data' => $updatedRecord]);
        }
        if ($module === 'clearance') {
            $record = DB::table('clearance_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
            abort_unless($record, 404);
            abort_if($record->status === 'complete', 409, 'Completed clearance records cannot be changed.');
            $next = match ($values['action']) {
                'approved' => 'approved',
                'complete' => 'complete',
                default => throw new HttpException(422, 'Unsupported clearance action.'),
            };
            abort_unless(($record->status === 'review' && $next === 'approved') || ($record->status === 'approved' && $next === 'complete'), 409, 'Clearance must follow review, approved, and complete workflow order.');
            if ($next === 'complete') {
                $unpaid = Installment::query()->where('lease_id', $record->lease_id)->where('status', '!=', 'paid')->exists();
                abort_unless(! $unpaid, 409, 'All lease installments must be paid before completing clearance.');
                abort_unless(! DB::table('arrears_records')->where('lease_id', $record->lease_id)->where('status', '!=', 'complete')->exists(), 409, 'Open arrears must be completed before clearance.');
            }
            $audit = json_decode($record->audit ?? '[]', true) ?: [];
            $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'clearance.'.$next, 'before' => $record->status, 'after' => $next, 'notes' => $values['note'] ?? null];
            DB::table('clearance_records')->where('id', $id)->update(['status' => $next, 'audit' => json_encode($audit), 'updated_at' => now()]);

            return response()->json(['message' => 'Clearance status updated.', 'data' => $this->clearanceResource((array) DB::table('clearance_records')->find($id))]);
        }
        if ($module === 'contracts') {
            $record = DB::table('agent_contracts')->where('organisation_id', $context['organisation_id'])->find($id);
            abort_unless($record, 404);
            $next = match ($values['action']) {
                'review' => 'review',
                'approved' => 'approved',
                default => throw new HttpException(422, 'Unsupported contract action.'),
            };
            abort_unless(($record->status === 'draft' && $next === 'review') || ($record->status === 'review' && $next === 'approved'), 409, 'Contract must follow draft, review, and approved workflow order.');
            if ($next === 'approved') {
                abort_unless($record->attachment_path, 409, 'A signed contract attachment is required before approval.');
            }
            $audit = json_decode($record->audit ?? '[]', true) ?: [];
            $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'contract.'.$next, 'before' => $record->status, 'after' => $next, 'notes' => $values['note'] ?? null];
            DB::table('agent_contracts')->where('id', $id)->update(['status' => $next, 'audit' => json_encode($audit), 'reviewed_by_user_id' => $next === 'approved' ? $request->user()->id : $record->reviewed_by_user_id, 'reviewed_at' => $next === 'approved' ? now() : $record->reviewed_at, 'updated_at' => now()]);

            return response()->json(['message' => 'Contract status updated.', 'data' => $this->contractResource((array) DB::table('agent_contracts')->find($id))]);
        }
        if ($module === 'handovers') {
            $next = match ($values['action']) {
                'ready' => 'ready',
                'complete' => 'complete',
                default => throw new HttpException(422, 'Unsupported handover action.'),
            };
            DB::transaction(function () use ($request, $context, $agency, $id, $next, $values): void {
                $record = DB::table('handover_records')
                    ->where('organisation_id', $context['organisation_id'])
                    ->when($agency, fn ($query) => $query->where('agency_id', $agency->id))
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();
                abort_unless($record, 404);
                abort_unless(($record->status === 'draft' && $next === 'ready') || ($record->status === 'ready' && $next === 'complete'), 409, 'Handover must follow draft, ready, and complete workflow order.');
                if ($next === 'ready') {
                    abort_unless($record->attachment_path, 409, 'Upload handover evidence before marking the handover ready.');
                } else {
                    $lease = Lease::query()->whereKey($record->lease_id)->lockForUpdate()->firstOrFail();
                    abort_unless(in_array($lease->status, ['approved', 'active'], true), 409, 'The lease must be approved before vehicle handover can be completed.');
                    if ($lease->status === 'approved') {
                        app(ActivatePendingLease::class)($lease, CarbonImmutable::parse($record->date));
                    }
                }
                $audit = json_decode($record->audit ?? '[]', true) ?: [];
                $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'handover.'.$next, 'before' => $record->status, 'after' => $next, 'notes' => $values['note'] ?? null];
                DB::table('handover_records')->where('id', $id)->update(['status' => $next, 'audit' => json_encode($audit), 'updated_at' => now()]);
            });

            return response()->json(['message' => 'Handover status updated.', 'data' => $this->handoverResource((array) DB::table('handover_records')->find($id))]);
        }
        if ($module === 'reconciliation') {
            $record = DB::table('reconciliation_records')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
            abort_unless($record, 404);
            abort_if($record->status === 'matched' && $values['action'] === 'matched', 409, 'This reconciliation is already matched.');
            abort_unless(in_array($values['action'], ['matched', 'exception'], true), 422, 'Unsupported reconciliation action.');
            if ($values['action'] === 'matched') {
                abort_unless((float) $record->variance === 0.0, 409, 'A reconciliation can be matched only when variance is zero.');
                $payment = Payment::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $record->agency_id)->findOrFail($record->payment_id);
                abort_unless(mb_strtolower(trim($record->external_reference)) === mb_strtolower(trim($payment->reference)), 409, 'External reference must match the selected payment before confirming a match.');
            }
            $next = $values['action'];
            $audit = json_decode($record->audit ?? '[]', true) ?: [];
            $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'reconciliation.'.$next, 'before' => $record->status, 'after' => $next, 'notes' => $values['note'] ?? null];
            DB::table('reconciliation_records')->where('id', $id)->update(['status' => $next, 'audit' => json_encode($audit), 'updated_at' => now()]);

            return response()->json(['message' => 'Reconciliation status updated.', 'data' => $this->reconciliationResource((array) DB::table('reconciliation_records')->find($id))]);
        }
        if ($module === 'support') {
            $this->authorizeSupportResolution($request, $context);
            $record = DB::table('support_tickets')->where('organisation_id', $context['organisation_id'])->when($agency, fn ($q) => $q->where('agency_id', $agency->id))->find($id);
            abort_unless($record, 404);
            $next = match ($values['action']) {
                'assigned' => 'assigned',
                'complete' => 'complete',
                default => throw new HttpException(422, 'Unsupported support ticket action.'),
            };
            abort_if($record->status === 'complete', 409, 'Completed support tickets cannot be changed.');
            $audit = json_decode($record->audit ?? '[]', true) ?: [];
            $audit[] = ['date' => now()->toDateTimeString(), 'actor' => $request->user()->name, 'action' => 'support.'.$next, 'before' => $record->status, 'after' => $next, 'notes' => $values['note'] ?? null];
            $update = ['status' => $next, 'audit' => json_encode($audit), 'updated_at' => now()];
            if ($next === 'complete') {
                $update['resolved_date'] = $record->resolved_date ?: today()->toDateString();
            }
            DB::table('support_tickets')->where('id', $id)->update($update);

            if ($next === 'assigned' && ! empty($record->assignee)) {
                $assigneeUser = User::query()->where('name', $record->assignee)->where('status', 'active')->first();
                if ($assigneeUser) {
                    NotificationDispatcher::send('support_assigned', (int) $context['organisation_id'], [
                        'assignee_name' => $assigneeUser->name,
                        'ticket_code' => $record->code ?: RecordCode::for('support', $id),
                        'ticket_name' => $record->name,
                    ], [
                        'users' => [$assigneeUser],
                    ]);
                }
            } elseif ($next === 'complete') {
                $requester = $record->created_by_user_id ? User::query()->find($record->created_by_user_id) : null;
                $assigneeUser = ! empty($record->assignee) ? User::query()->where('name', $record->assignee)->where('status', 'active')->first() : null;
                $users = array_values(array_filter([$requester, $assigneeUser]));
                NotificationDispatcher::send('support_closed', (int) $context['organisation_id'], [
                    'ticket_code' => $record->code ?: RecordCode::for('support', $id),
                    'ticket_name' => $record->name,
                    'status' => 'resolved',
                    'resolution_note' => $values['note'] ?? '',
                ], [
                    'users' => $users,
                ]);
            }

            return response()->json(['message' => 'Support ticket status updated.', 'data' => $this->supportResource((array) DB::table('support_tickets')->find($id))]);
        }
        if ($module === 'agreements') {
            $lease = Lease::query()->where('organisation_id', $context['organisation_id'])->when($agency, fn (Builder $q) => $q->where('agency_id', $agency->id))->findOrFail($id);
            if ($values['action'] === 'complete') {
                $installments = $lease->installments()->get();
                abort_unless($lease->status === 'active' && $installments->count() === $lease->installment_count && $installments->every(fn (Installment $item): bool => $item->status === 'paid'), 409, 'All installments must be paid before completing this agreement.');
                abort_if($lease->payments()->where('status', 'pending')->exists(), 409, 'A pending payment must be reviewed first.');
                $lease->update(['status' => 'completed']);
                Vehicle::query()->whereKey($lease->vehicle_id)->where('agency_id', $lease->agency_id)->update(['status' => 'available']);
            } elseif ($values['action'] === 'approve') {
                abort_unless($lease->status === 'pending', 409, 'Only pending agreements can be approved.');
                $lease->update(['status' => 'approved']);
            } elseif ($values['action'] === 'active') {
                abort_unless($lease->status === 'draft', 409, 'Only draft agreements can be activated.');
                $lease->update(['status' => 'active']);
            } else {
                abort(422, 'Unsupported agreement action.');
            }

            return response()->json(['message' => 'Agreement status updated.', 'data' => $lease->fresh()]);
        }
        if ($module === 'payments') {
            $payment = Payment::query()->where('organisation_id', $context['organisation_id'])->when($agency, fn (Builder $q) => $q->where('agency_id', $agency->id))->findOrFail($id);
            abort_unless(in_array($values['action'], ['approve', 'reject'], true), 422, 'Unsupported payment action.');
            abort_unless(in_array($payment->status, ['pending', 'received'], true), 409, 'Only unconfirmed payments can be reviewed.');
            $pesapalStatus = null;
            if ($values['action'] === 'approve' && $payment->payment_method === 'pesapal') {
                abort_unless($payment->driver_submitted_at, 409, 'The driver must submit the payment and receipt for review first.');
                abort_unless($payment->pesapal_tracking_id, 409, 'This Pesapal payment has no gateway tracking ID.');
                $localSimulation = app()->environment('local');
                if ($localSimulation && ! str_starts_with((string) $payment->pesapal_tracking_id, 'LOCAL-TEST-')) {
                    $payment->update([
                        'pesapal_tracking_id' => 'LOCAL-TEST-'.Str::upper(Str::random(24)),
                        'pesapal_status' => 'COMPLETED',
                        'pesapal_checkout_url' => null,
                    ]);
                }
                if (! $localSimulation) {
                    $pesapalStatus = $pesapal->transactionStatus($payment->pesapal_tracking_id);
                    abort_unless(
                        ($pesapalStatus['merchant_reference'] ?? null) === $payment->reference
                            && number_format((float) ($pesapalStatus['amount'] ?? 0), 2, '.', '') === number_format((float) $payment->amount, 2, '.', '')
                            && strtoupper((string) ($pesapalStatus['currency'] ?? '')) === 'TZS'
                            && strtoupper((string) ($pesapalStatus['payment_status_description'] ?? '')) === 'COMPLETED',
                        409,
                        'Pesapal has not confirmed this payment as completed.',
                    );
                }
            }
            if ($values['action'] === 'approve' && $payment->lease_id) {
                $payment = DB::transaction(function () use ($payment, $request, $values): Payment {
                    $lease = Lease::query()->whereKey($payment->lease_id)->lockForUpdate()->firstOrFail();
                    $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
                    abort_unless(in_array($lockedPayment->status, ['pending', 'received'], true), 409, 'This payment has already been processed.');

                    if ($lockedPayment->payment_method === 'pesapal' && $lockedPayment->installment_id) {
                        abort_unless($lockedPayment->driver_submitted_at && $lockedPayment->pesapal_status === 'COMPLETED', 409, 'The Pesapal payment must be completed and submitted by the driver first.');
                        $dueInstallments = $lease->installments()
                            ->where('status', 'due')
                            ->whereDate('due_date', '<=', now('Africa/Dar_es_Salaam')->toDateString())
                            ->orderBy('due_date')
                            ->orderBy('installment_number')
                            ->lockForUpdate()
                            ->get();
                        $firstDueInstallment = $dueInstallments->first(fn (Installment $installment): bool => (float) $installment->paid_amount < (float) $installment->amount);
                        abort_unless(
                            $firstDueInstallment && (int) $firstDueInstallment->getKey() === (int) $lockedPayment->installment_id,
                            409,
                            'An earlier installment must be paid first.',
                        );

                        $remainingPaymentCents = (int) round((float) $lockedPayment->amount * 100);
                        $availableDueCents = $dueInstallments->sum(fn (Installment $installment): int => max(
                            0,
                            (int) round(((float) $installment->amount - (float) $installment->paid_amount) * 100),
                        ));
                        abort_unless(
                            $remainingPaymentCents > 0 && $remainingPaymentCents <= $availableDueCents,
                            409,
                            'The payment is greater than the remaining overdue and today balance.',
                        );

                        $coveredCount = 0;
                        $allocationHistory = [];
                        foreach ($dueInstallments as $dueInstallment) {
                            $outstandingCents = max(
                                0,
                                (int) round(((float) $dueInstallment->amount - (float) $dueInstallment->paid_amount) * 100),
                            );
                            if ($outstandingCents === 0) {
                                continue;
                            }

                            $appliedCents = min($remainingPaymentCents, $outstandingCents);
                            $paidAmountCents = (int) round((float) $dueInstallment->paid_amount * 100) + $appliedCents;
                            $balanceAfterCents = max(0, (int) round((float) $dueInstallment->amount * 100) - $paidAmountCents);
                            $isComplete = $paidAmountCents >= (int) round((float) $dueInstallment->amount * 100);
                            $allocationHistory[] = [
                                'installment_id' => (int) $dueInstallment->getKey(),
                                'installment_number' => (int) $dueInstallment->installment_number,
                                'due_date' => $dueInstallment->due_date->toDateString(),
                                'balance_before' => number_format($outstandingCents / 100, 2, '.', ''),
                                'amount_applied' => number_format($appliedCents / 100, 2, '.', ''),
                                'balance_after' => number_format($balanceAfterCents / 100, 2, '.', ''),
                                'status' => $isComplete ? 'paid' : 'partial',
                            ];
                            $dueInstallment->update([
                                'paid_amount' => number_format($paidAmountCents / 100, 2, '.', ''),
                                'status' => $isComplete ? 'paid' : 'due',
                                'paid_at' => $isComplete ? now() : null,
                            ]);

                            $remainingPaymentCents -= $appliedCents;
                            $coveredCount++;
                            if ($remainingPaymentCents === 0) {
                                break;
                            }
                        }
                        abort_unless($remainingPaymentCents === 0, 409, 'The installment balances changed. Review the driver account before confirming.');

                        $lockedPayment->update([
                            'status' => 'paid',
                            'installments_covered' => $coveredCount,
                            'installment_allocation' => $allocationHistory,
                            'pesapal_status' => 'COMPLETED',
                            'reviewed_by_user_id' => $request->user()->id,
                            'reviewed_at' => now(),
                            'review_note' => $values['note'] ?? null,
                        ]);

                        return $lockedPayment;
                    }

                    $due = $lease->installments()->where('status', 'due')->whereDate('due_date', '<=', $payment->due_through)->orderBy('installment_number')->get();
                    $covered = collect();
                    $coveredCents = 0;
                    foreach ($due as $item) {
                        if ($coveredCents >= (int) round((float) $payment->amount * 100)) {
                            break;
                        }
                        $covered->push($item);
                        $coveredCents += (int) round((float) $item->amount * 100);
                    }
                    abort_unless($coveredCents === (int) round((float) $payment->amount * 100), 409, 'Payment must exactly cover one or more outstanding installments.');
                    $covered->each(fn (Installment $item) => $item->update(['status' => 'paid', 'paid_at' => now()]));
                    $allocationHistory = $covered->map(fn (Installment $item): array => [
                        'installment_id' => (int) $item->getKey(),
                        'installment_number' => (int) $item->installment_number,
                        'due_date' => $item->due_date->toDateString(),
                        'balance_before' => number_format((float) $item->amount, 2, '.', ''),
                        'amount_applied' => number_format((float) $item->amount, 2, '.', ''),
                        'balance_after' => '0.00',
                        'status' => 'paid',
                    ])->all();
                    $lockedPayment->update([
                        'status' => 'paid',
                        'installments_covered' => $covered->count(),
                        'installment_allocation' => $allocationHistory,
                        'reviewed_by_user_id' => $request->user()->id,
                        'reviewed_at' => now(),
                        'review_note' => $request->input('note'),
                    ]);

                    return $lockedPayment;
                });
            } else {
                $payment->update(['status' => $values['action'] === 'approve' ? ($payment->invoice_id ? 'paid' : 'received') : 'rejected', 'reviewed_by_user_id' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $values['note'] ?? null]);
            }

            if ($payment->invoice_id && $values['action'] === 'approve') {
                $invoice = Invoice::query()->findOrFail($payment->invoice_id);
                $settledAmount = Payment::query()->where('invoice_id', $invoice->id)->where('status', 'paid')->sum('amount');
                $invoice->update(['status' => (float) $settledAmount >= (float) $invoice->total_amount ? 'paid' : 'issued']);
            }

            return response()->json(['message' => 'Payment review saved.', 'data' => $payment->fresh()]);
        }
        abort(422, 'Installment actions are handled through payment confirmation.');
    }

    public function attachment(Request $request, string $module, int $id): StreamedResponse
    {
        $this->ensureModule($module);
        $context = $this->context($request, $this->permissionFor($module));
        $agencyId = $context['agency_id'] ?? $request->integer('agency_id');
        $recordType = $request->query('record_type', $request->query('recordType', ''));
        $path = match ($module) {
            'agreements' => Lease::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->findOrFail($id)->attachment_path,
            'arrears' => DB::table('arrears_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->value('attachment_path'),
            'clearance' => DB::table('clearance_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('id', $id)->value('attachment_path'),
            'contracts' => DB::table('agent_contracts')->where('organisation_id', $context['organisation_id'])->where('id', $id)->value('attachment_path'),
            'handovers' => $request->query->has('gallery_index')
                ? data_get(json_decode(DB::table('handover_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->findOrFail($id)->gallery ?? '[]', true), $request->integer('gallery_index').'.path')
                : DB::table('handover_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->findOrFail($id)->attachment_path,
            'reconciliation' => DB::table('reconciliation_records')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->findOrFail($id)->attachment_path,
            'support' => DB::table('support_tickets')->where('organisation_id', $context['organisation_id'])->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->findOrFail($id)->attachment_path,
            'drivers' => $recordType === 'application'
                ? data_get(Application::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->where('type', 'driver')->findOrFail($id)->details, 'attachment_path')
                : Driver::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->findOrFail($id)->license_document_path,
            'payments' => Payment::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->findOrFail($id)->attachment_path,
            default => null,
        };
        abort_unless($path, 404, 'No attachment is available for this record.');

        return Storage::disk('local')->download($path);
    }

    public function pdf(Request $request, string $module, int $id): Response
    {
        $result = $this->show($request, $module, $id)->getData(true)['data'];
        if ($module === 'handovers') {
            return HandoverPdfDocument::download($result);
        }

        $lines = [$module.' record', 'Record ID: '.$id];
        foreach ($result as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $lines[] = str_replace('_', ' ', ucfirst($key)).': '.($value ?? '');
            }
        }

        return SimplePdfDocument::download($module.'-'.$id.'.pdf', $lines);
    }

    private function driverIndex(array $filters, array $context, ?int $agencyId): JsonResponse
    {
        $drivers = Driver::query()->where('organisation_id', $context['organisation_id'])->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with(['agency:id,name', 'user:id,name,email,phone', 'region:id,name'])->get()->map(fn (Driver $driver): array => [
            'id' => $driver->id, 'code' => RecordCode::for('drivers', $driver->id), 'record_type' => 'driver', 'driver_number' => $driver->driver_number, 'name' => $driver->user?->name, 'email' => $driver->user?->email, 'contact' => $driver->user?->phone, 'agency_id' => $driver->agency_id, 'agency' => $driver->agency?->name, 'region' => $driver->region?->name, 'license_number' => $driver->license_number, 'verification' => $driver->verification_status, 'risk' => $driver->risk_level, 'status' => $driver->status === 'active' ? 'approved' : $driver->status, 'date' => $driver->created_at?->toDateString(),
        ]);
        $applications = Application::query()->where('organisation_id', $context['organisation_id'])->where('type', 'driver')->whereNull('applicant_user_id')->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))->with('agency:id,name')->get()->map(fn (Application $app): array => [
            'id' => $app->id, 'code' => RecordCode::for('driver-applications', $app->id), 'record_type' => 'application', 'name' => $app->details['name'] ?? null, 'email' => $app->details['email'] ?? null, 'contact' => $app->details['contact'] ?? null, 'agency_id' => $app->agency_id, 'agency' => $app->agency?->name, 'region' => Region::query()->whereKey($app->details['region_id'] ?? 0)->value('name'), 'license_number' => $app->details['license_number'] ?? null, 'verification' => $app->details['verification_status'] ?? 'pending', 'risk' => $app->details['risk_level'] ?? null, 'status' => $app->status, 'date' => $app->submitted_at?->toDateString(),
        ]);
        $records = $drivers->concat($applications)
            ->when($filters['status'] ?? null, fn ($items, $status) => $items->where('status', $status))
            ->when($filters['region'] ?? null, fn ($items, $region) => $items->where('region', $region))
            ->when($filters['risk'] ?? null, fn ($items, $risk) => $items->where('risk', $risk))
            ->when($filters['date_from'] ?? null, fn ($items, $date) => $items->filter(fn (array $row) => ($row['date'] ?? '') >= $date))
            ->when($filters['date_to'] ?? null, fn ($items, $date) => $items->filter(fn (array $row) => ($row['date'] ?? '') <= $date))
            ->when($filters['search'] ?? null, fn ($items, $search) => $items->filter(fn (array $row) => str_contains(mb_strtolower(implode(' ', array_filter($row, 'is_scalar'))), mb_strtolower($search))))
            ->sortByDesc('date')->values();
        $perPage = $filters['per_page'] ?? 15;
        $page = max(1, request()->integer('page', 1));

        return response()->json(['data' => $records->forPage($page, $perPage)->values(), 'meta' => ['current_page' => $page, 'per_page' => $perPage, 'total' => $records->count(), 'last_page' => max(1, (int) ceil($records->count() / $perPage))]]);
    }

    public function optionsAndAgencies(Request $request): JsonResponse
    {
        return $this->options($request);
    }

    private function storeAgreement(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        $driver = Driver::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->where('status', 'active')->findOrFail($values['driver_id']);
        abort_if($driver->leases()->whereIn('status', ['pending', 'approved', 'active'])->exists(), 409, 'This driver already has a pending or active agreement.');
        abort_if(Lease::query()->where('organisation_id', $context['organisation_id'])->where('lease_number', $values['lease_number'])->exists(), 409, 'This lease number is already in use.');
        $vehicle = Vehicle::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->where('status', 'available')->findOrFail($values['vehicle_id']);
        $agencyAssignment = $vehicle->currentAgencyAssignment()->first();
        abort_unless($agencyAssignment, 409, 'This vehicle has no active agency contract assignment.');
        abort_if(($values['deposit'] ?? 0) >= $values['total_amount'], 422, 'Deposit must be less than the total amount.');
        abort_if(($values['plan'] === 'Custom') && blank($values['rationale'] ?? null), 422, 'Custom term rationale is required for the Custom plan.');
        abort_if(isset($values['disclosureDate'], $values['delivered_at']) && $values['disclosureDate'] > $values['delivered_at'], 422, 'Disclosure must be delivered on or before signature.');
        $count = (int) $values['installment_count'];
        $totalCents = (int) round((float) $values['total_amount'] * 100);
        $installmentCents = (int) round((float) $values['daily_installment'] * 100);
        abort_unless($totalCents >= $count, 422, 'The total amount must cover at least TZS 0.01 for each installment.');
        abort_unless($installmentCents === (int) round($totalCents / $count), 422, 'Installment amount must match the total amount divided by the installment count.');
        $frequency = $values['frequency'] ?? 'Daily';
        $lease = DB::transaction(function () use ($request, $agency, $driver, $vehicle, $values, $count, $frequency): Lease {
            $lease = Lease::query()->create([
                'organisation_id' => $agency->organisation_id, 'agency_id' => $agency->id, 'driver_id' => $driver->id, 'vehicle_id' => $vehicle->id, 'created_by_user_id' => $request->user()->id,
                'lease_number' => $values['lease_number'], 'name' => $values['name'], 'plan' => $values['plan'], 'frequency' => $frequency, 'total_amount' => $values['total_amount'], 'deposit' => $values['deposit'] ?? 0,
                'daily_installment' => $values['daily_installment'], 'installment_count' => $count, 'agreement_date' => $values['date'] ?? null, 'start_date' => null, 'first_due_date' => null, 'end_date' => null, 'delivered_at' => null,
                'grace_days' => $values['graceDays'] ?? 0, 'method' => $values['method'] ?? null, 'rationale' => $values['rationale'] ?? null, 'disclosure_version' => $values['disclosureVersion'] ?? null, 'disclosure_date' => $values['disclosureDate'] ?? null,
                'fee_disclosure' => $values['feeDisclosure'] ?? null, 'ownership_terms' => $values['ownershipTerms'] ?? null, 'early_settlement' => $values['earlySettlement'] ?? null, 'default_terms' => $values['defaultTerms'] ?? null, 'notes' => $values['notes'] ?? null,
                'attachment_path' => $request->file('attachment')?->store('agreement-documents', 'local'), 'attachment_name' => $request->file('attachment')?->getClientOriginalName(), 'status' => 'pending',
            ]);
            $vehicle->update(['status' => 'assigned']);

            return $lease->load(['agency:id,name', 'driver.user:id,name', 'vehicle:id,registration_number,model', 'installments']);
        });

        return response()->json(['message' => 'Agreement submitted for approval. Once approved, record the vehicle handover to activate it and start installments.', 'data' => $lease], 201);
    }

    private function storeArrears(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        $installment = Installment::query()
            ->whereKey($values['installment_id'])
            ->where('status', 'due')
            ->whereDate('due_date', '<', now('Africa/Dar_es_Salaam')->toDateString())
            ->whereHas('lease', fn (Builder $query) => $query
                ->where('organisation_id', $context['organisation_id'])
                ->where('agency_id', $agency->id))
            ->with('lease.driver.user:id,name,phone')
            ->first();
        abort_unless($installment, 422, 'Select an overdue unpaid installment from this agency.');
        abort_if(DB::table('arrears_records')->where('installment_id', $installment->id)->exists(), 409, 'An arrears case already exists for this overdue installment.');

        $lease = $installment->lease;
        $driverUser = $lease->driver?->user;
        abort_unless($driverUser?->name && $driverUser?->phone, 422, 'The linked driver must have a name and contact number before arrears can be created.');
        $attachment = $request->file('attachment');
        $id = DB::table('arrears_records')->insertGetId([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'driver_id' => $lease->driver_id, 'lease_id' => $lease->id, 'installment_id' => $installment->id, 'created_by_user_id' => $request->user()->id,
            'name' => $driverUser->name, 'amount' => $installment->amount, 'due_date' => $installment->due_date, 'contact' => $driverUser->phone, 'reason' => $values['reason'] ?? null, 'reminder' => $values['reminder'] ?? null, 'priority' => $values['priority'] ?? 'Medium',
            'next_contact' => $values['nextContact'] ?? null, 'notes' => $values['notes'] ?? null, 'attachment_path' => $attachment?->store('arrears-documents', 'local'), 'attachment_name' => $attachment?->getClientOriginalName(), 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $record = (array) DB::table('arrears_records')->find($id);
        $attachment = ! empty($record['attachment_path']) ? ['available' => true, 'name' => $record['attachment_name'] ?? null, 'download_url' => route('api.v1.workspace.attachment', ['module' => 'arrears', 'id' => $id])] : null;
        unset($record['attachment_path'], $record['attachment_name']);
        $record['attachment'] = $attachment;

        return response()->json(['message' => 'Arrears record created.', 'data' => $record], 201);
    }

    private function storeDriverApplication(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        abort_if(User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($values['email'])])->exists(), 409, 'A user already exists with this email.');
        $details = $values;
        unset($details['attachment']);
        $details['contact'] = $this->normalizeTanzaniaPhone($details['contact']);
        $details['license_number'] = $values['license_number'];
        $details['identity_type'] = $values['identityType'] ?? null;
        $details['licence_class'] = $values['licenceClass'] ?? null;
        $details['operating_use'] = $values['operatingUse'] ?? null;
        $details['operator_permit'] = $values['operatorPermit'] ?? null;
        $details['permit_expiry'] = $values['permitExpiry'] ?? null;
        $details['risk_level'] = $values['risk'] ?? null;
        $details['verification_status'] = mb_strtolower($values['verification'] ?? 'pending');
        if ($request->file('attachment')) {
            $details['attachment_path'] = $request->file('attachment')->store('driver-licenses', 'local');
            $details['attachment_name'] = $request->file('attachment')->getClientOriginalName();
        }
        $application = Application::query()->create([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'submitted_by_user_id' => $request->user()->id,
            'type' => 'driver', 'status' => 'review', 'details' => $details, 'submitted_at' => now(),
        ]);

        return response()->json(['message' => 'Driver record submitted for review.', 'data' => ['id' => $application->id, 'agency_id' => $agency->id, 'status' => $application->status, 'details' => $application->details]], 201);
    }

    private function normalizeTanzaniaPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '255'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '255')) {
            $digits = '255'.$digits;
        }
        abort_unless(preg_match('/^255[67]\d{8}$/', $digits) === 1, 422, 'Enter a valid Tanzania mobile number.');

        return '+'.$digits;
    }

    private function submitApplicationForReview(Application $application): JsonResponse
    {
        abort_unless(in_array($application->status, ['draft', 'rejected'], true), 409, 'Only draft or rejected applications can be submitted for review.');
        $application->update(['status' => 'review', 'submitted_at' => now(), 'review_note' => null, 'reviewed_by_user_id' => null, 'reviewed_at' => null]);

        return response()->json(['message' => 'Driver application submitted for review.', 'data' => ['id' => $application->id, 'status' => $application->status]]);
    }

    private function storeInstallment(Agency $agency, array $context, array $values): JsonResponse
    {
        $lease = Lease::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->findOrFail($values['leaseRef']);
        abort_if($lease->installments()->where('installment_number', $values['sequence'])->exists(), 409, 'This installment number already exists for the lease.');
        $installment = Installment::query()->create(['lease_id' => $lease->id, 'installment_number' => $values['sequence'], 'name' => $values['name'], 'due_date' => $values['due'], 'expected_date' => $values['expectedDate'] ?? null, 'amount' => $values['amount'], 'notes' => $values['notes'] ?? null, 'status' => 'due']);

        return response()->json(['message' => 'Installment created.', 'data' => $installment->load('lease:id,agency_id,lease_number,driver_id')], 201);
    }

    private function storePayment(Request $request, Agency $agency, array $context, array $values): JsonResponse
    {
        abort_unless(! ($values['leaseRef'] ?? null) || ! ($values['saleRef'] ?? null), 422, 'Choose a lease or a sales invoice, not both.');
        $lease = isset($values['leaseRef']) ? Lease::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->with('driver')->findOrFail($values['leaseRef']) : null;
        $invoice = isset($values['saleRef']) ? Invoice::query()->where('organisation_id', $context['organisation_id'])->where('agency_id', $agency->id)->findOrFail($values['saleRef']) : null;
        $attachment = $request->file('attachment');
        $payment = Payment::query()->create([
            'organisation_id' => $context['organisation_id'], 'agency_id' => $agency->id, 'driver_id' => $lease?->driver_id,
            'lease_id' => $lease?->id, 'invoice_id' => $invoice?->id, 'submitted_by_user_id' => $request->user()->id, 'amount' => $values['amount'], 'installments_covered' => 0, 'due_through' => $values['date'],
            'payment_method' => $values['payment_method'], 'source' => 'agency_recorded', 'status' => 'received', 'reference' => $values['reference'], 'submitted_at' => now(),
            'name' => $values['name'], 'payer' => $values['payer'] ?? null, 'currency' => $values['currency'] ?? 'TZS', 'payment_date' => $values['date'], 'settled_date' => $values['settledDate'] ?? null, 'method' => $values['method'] ?? null, 'channel' => $values['payment_method'], 'notes' => $values['notes'] ?? null,
            'attachment_path' => $attachment?->store('payment-documents', 'local'), 'attachment_name' => $attachment?->getClientOriginalName(),
        ]);

        return response()->json(['message' => 'Payment recorded.', 'data' => $payment->load(['lease:id,lease_number', 'invoice:id,invoice_number', 'driver.user:id,name'])], 201);
    }

    private function context(Request $request, string $permission): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $memberships = $user->memberships()->where('status', 'active')->with(['roles', 'agency'])->get();
        $superadminMembership = $memberships->first(fn (Membership $membership): bool => $membership->roles->contains('slug', 'superadmin'));
        if ($superadminMembership) {
            return ['organisation_id' => $superadminMembership->organisation_id, 'agency_id' => null, 'superadmin' => true, 'support_officer' => false];
        }
        $supportMembership = $memberships->first(fn (Membership $membership): bool => $membership->agency_id === null
            && $membership->roles->contains('slug', 'support-officer')
            && $membership->roles->flatMap->permissions->contains('code', 'support.read'));
        if ($supportMembership && str_starts_with($permission, 'support.')) {
            return ['organisation_id' => $supportMembership->organisation_id, 'agency_id' => null, 'superadmin' => false, 'support_officer' => true];
        }
        $membership = $memberships->first(fn (Membership $item): bool => $item->agency_id !== null && $item->roles->flatMap->permissions->contains('code', $permission));
        abort_unless($membership && $membership->agency?->status === 'active', 403, 'An active agency membership with the required permission is required.');

        return ['organisation_id' => $membership->organisation_id, 'agency_id' => $membership->agency_id, 'superadmin' => false, 'support_officer' => false];
    }

    private function supportContext(Request $request): array
    {
        $context = $this->context($request, 'support.read');
        abort_unless($context['superadmin'] || $context['support_officer'], 403, 'Only a superadmin or Support Officer can access driver support requests.');

        return $context;
    }

    /**
     * @return list<array{name: string, role: string}>
     */
    private function supportAssignees(int $organisationId): array
    {
        return Membership::query()
            ->where('organisation_id', $organisationId)
            ->whereNull('agency_id')
            ->where('status', 'active')
            ->whereHas('user', fn (Builder $query) => $query->where('status', 'active'))
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('slug', self::SUPPORT_STAFF_ROLE_SLUGS))
            ->with(['user:id,name', 'roles:id,name,slug'])
            ->get()
            ->groupBy('user_id')
            ->map(fn ($memberships): array => [
                'name' => (string) $memberships->first()->user?->name,
                'role' => $memberships->flatMap->roles
                    ->whereIn('slug', self::SUPPORT_STAFF_ROLE_SLUGS)
                    ->pluck('name')
                    ->unique()
                    ->implode(', '),
            ])
            ->filter(fn (array $assignee): bool => $assignee['name'] !== '')
            ->values()
            ->all();
    }

    private function authorizeSupportResolution(Request $request, array $context): void
    {
        if ($request->input('action') === 'complete') {
            abort_unless($context['superadmin'] || $context['support_officer'], 403, 'Only a superadmin or Support Officer can close support tickets.');
        }
    }

    private function agency(array $context, ?int $agencyId): Agency
    {
        abort_unless($agencyId, 422, 'agency_id is required for a superadmin request.');
        if (! $context['superadmin']) {
            $this->assertAgencyAccess($context, $agencyId);
        }

        return Agency::query()->where('organisation_id', $context['organisation_id'])->where('status', 'active')->findOrFail($agencyId);
    }

    private function assertAgencyAccess(array $context, ?int $agencyId): void
    {
        abort_unless($agencyId && (int) $context['agency_id'] === (int) $agencyId || $context['superadmin'], 404, 'The selected agency is outside your access scope.');
    }

    private function permissionFor(string $module): string
    {
        if ($module === 'support') {
            return 'support.read';
        }

        if ($module === 'contracts') {
            return 'manage_organisations';
        }

        return in_array($module, ['agreements', 'clearance', 'drivers', 'handovers'], true) ? 'manage_drivers' : 'manage_collections';
    }

    private function ensureModule(string $module): void
    {
        abort_unless(in_array($module, self::MODULES, true), 404);
    }
}
