<?php

namespace App\Http\Controllers\Web;

use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataItem;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineRequestItem;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyVaccineRequestController
{
    private const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'shipped' => 'Shipped',
        'received' => 'Received',
        'rejected' => 'Rejected',
    ];

    public function index(Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $filters = $this->validatedFilters($request);
        $user = $request->user();
        $villageIds = $this->activeWardIds($user->getKey())
            ->merge(DB::table('vaccine_requests')
                ->where('requested_by_user_id', $user->getKey())
                ->pluck('village_id'))
            ->unique()
            ->values();
        $statusCounts = $this->statusCounts($user->getKey());
        $requests = $this->filteredRequests($user->getKey(), $filters)
            ->orderByDesc('request_id')
            ->paginate(6)
            ->withQueryString();

        return view('health-workers.vaccine-requests.index', [
            'requests' => $requests,
            'filters' => $filters + ['search' => '', 'village_id' => '', 'status' => '', 'date_from' => '', 'date_to' => ''],
            'villages' => Ward::query()
                ->whereIn('id', $villageIds)
                ->orderBy('name')
                ->get(['id', 'name']),
            'statusOptions' => self::STATUSES,
            'stats' => [
                'total' => VaccineRequest::query()->where('requested_by_user_id', $user->getKey())->count(),
                'pending' => $statusCounts->get('pending', 0),
                'processing' => $statusCounts->get('approved', 0) + $statusCounts->get('shipped', 0),
                'received' => $statusCounts->get('received', 0),
                'rejected' => $statusCounts->get('rejected', 0),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeHealthWorker($request);

        return view('health-workers.vaccine-requests.create', [
            'villages' => $this->assignedVillages($request->user()->getKey()),
            'vaccines' => Vaccine::query()
                ->where('is_active', true)
                ->orderBy('vaccine_name')
                ->get(['vaccine_id', 'vaccine_name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        $validated = $request->validate([
            'village_id' => ['required', 'integer', Rule::exists('wards', 'id')],
            'needed_by_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'vaccines' => ['required', 'array', 'min:1', 'max:20'],
            'vaccines.*.vaccine_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'vaccines.*.requested_quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $wardIds = $this->activeWardIds($user->getKey());

        if (! $wardIds->contains((int) $validated['village_id'])) {
            throw ValidationException::withMessages([
                'village_id' => 'Select one of your currently assigned villages.',
            ]);
        }

        $pendingStatus = MasterDataItem::query()
            ->where('key', 'pending')
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'status'))
            ->first();

        abort_unless($pendingStatus, 500, 'The Pending vaccine request status is not configured.');

        $vaccineRequest = DB::transaction(function () use ($validated, $user, $pendingStatus): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()->create([
                'village_id' => $validated['village_id'],
                'requested_by_user_id' => $user->getKey(),
                'needed_by_date' => $validated['needed_by_date'],
                'status_value_id' => $pendingStatus->getKey(),
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['vaccines'] as $item) {
                VaccineRequestItem::query()->create([
                    'request_id' => $vaccineRequest->request_id,
                    'vaccine_id' => $item['vaccine_id'],
                    'requested_quantity' => $item['requested_quantity'],
                ]);
            }

            return $vaccineRequest;
        });

        return redirect()
            ->route('role.my-vaccine-requests.show', ['vaccineRequest' => $vaccineRequest])
            ->with('success', 'Vaccine request submitted successfully.');
    }

    public function show(string $roleSlug, VaccineRequest $vaccineRequest, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        abort_unless((int) $vaccineRequest->requested_by_user_id === (int) $request->user()->getKey(), 404);

        $vaccineRequest->load([
            'village:id,name',
            'status:id,key,value,label',
            'items.vaccine:vaccine_id,vaccine_name',
        ]);

        return view('health-workers.vaccine-requests.show', compact('vaccineRequest'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeHealthWorker($request);
        $filters = $this->validatedFilters($request);
        $requests = $this->filteredRequests($request->user()->getKey(), $filters)
            ->orderBy('request_id');

        return response()->streamDownload(function () use ($requests): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Request ID', 'Date', 'Village', 'Vaccine Types', 'Requested Quantities', 'Approved Quantities', 'Status']);

            $requests->chunkById(500, function ($chunk) use ($output): void {
                foreach ($chunk as $vaccineRequest) {
                    fputcsv($output, [
                        'REQ-'.str_pad((string) $vaccineRequest->request_id, 3, '0', STR_PAD_LEFT),
                        $vaccineRequest->created_at?->format('d M Y'),
                        $this->csvCell($vaccineRequest->village?->name),
                        $this->csvCell($vaccineRequest->items->pluck('vaccine.vaccine_name')->filter()->join(', ')),
                        $vaccineRequest->items->pluck('requested_quantity')->join(', '),
                        $vaccineRequest->items->map(fn (VaccineRequestItem $item) => $item->approved_quantity ?? '—')->join(', '),
                        $this->csvCell($this->statusLabel($vaccineRequest)),
                    ]);
                }
            }, 'request_id', 'request_id');

            fclose($output);
        }, 'my-vaccine-requests.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredRequests(int $userId, array $filters): Builder
    {
        return VaccineRequest::query()
            ->where('requested_by_user_id', $userId)
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'items.vaccine:vaccine_id,vaccine_name',
            ])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $requestId = preg_replace('/^REQ-?/i', '', $search);

                $query->where(function (Builder $query) use ($search, $requestId): void {
                    if ($requestId !== '' && ctype_digit($requestId)) {
                        $query->where('request_id', (int) $requestId)
                            ->orWhereHas('items.vaccine', fn (Builder $vaccineQuery) => $vaccineQuery
                                ->where('vaccine_name', 'like', '%'.$search.'%'));
                    } else {
                        $query->whereHas('items.vaccine', fn (Builder $vaccineQuery) => $vaccineQuery
                            ->where('vaccine_name', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->when(! empty($filters['village_id']), fn (Builder $query) => $query->where('village_id', $filters['village_id']))
            ->when(! empty($filters['status']), fn (Builder $query) => $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                ->where('key', $filters['status'])))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to']));
    }

    private function statusCounts(int $userId): Collection
    {
        return DB::table('vaccine_requests')
            ->leftJoin('master_data_items', 'vaccine_requests.status_value_id', '=', 'master_data_items.id')
            ->where('vaccine_requests.requested_by_user_id', $userId)
            ->select('master_data_items.key')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('master_data_items.key')
            ->get()
            ->mapWithKeys(fn (object $row) => [strtolower($row->key ?? 'unassigned') => (int) $row->total]);
    }

    private function assignedVillages(int $userId): Collection
    {
        return Ward::query()
            ->whereIn('id', $this->activeWardIds($userId))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function activeWardIds(int $userId): Collection
    {
        return HealthWorkerAssignment::query()
            ->where('health_worker_id', $userId)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'village_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
    }

    private function statusLabel(VaccineRequest $vaccineRequest): string
    {
        $status = $vaccineRequest->status;

        return $status?->label ?: $status?->value ?: ($status?->key ? Str::headline($status->key) : 'Pending');
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    private function authorizeHealthWorker(Request $request): void
    {
        $activeRole = $request->attributes->get('activeRole');

        abort_unless($activeRole && Str::slug($activeRole->name) === 'health-worker', 403);
    }
}
