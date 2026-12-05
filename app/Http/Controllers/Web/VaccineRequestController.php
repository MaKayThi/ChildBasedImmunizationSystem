<?php

namespace App\Http\Controllers\Web;

use App\Models\MasterDataItem;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VaccineRequestController
{
    private const DEFAULT_STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'shipped' => 'Shipped',
        'received' => 'Received',
    ];

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $statusCounts = $this->statusCounts();
        $statusOptions = $this->statusOptions();

        return view('vaccine-requests.index', [
            'requests' => $this->filteredRequests($filters)
                ->orderByDesc('request_id')
                ->paginate(10)
                ->withQueryString(),
            'stats' => [
                'total' => VaccineRequest::query()->count(),
                'pending' => $statusCounts->get('pending', 0),
                'approved' => $statusCounts->get('approved', 0),
                'awaiting_receipt' => $statusCounts->get('shipped', 0),
            ],
            'statusCounts' => $statusCounts,
            'statusOptions' => $statusOptions,
            'villages' => DB::table('wards')
                ->whereIn('id', DB::table('vaccine_requests')->select('village_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'vaccines' => Vaccine::query()
                ->whereIn('vaccine_id', DB::table('vaccine_request_items')->select('vaccine_id'))
                ->orderBy('vaccine_name')
                ->get(['vaccine_id', 'vaccine_name']),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'village_id' => $filters['village_id'] ?? '',
                'vaccine_id' => $filters['vaccine_id'] ?? '',
                'status' => $filters['status'] ?? '',
                'needed_by' => $filters['needed_by'] ?? '',
            ],
        ]);
    }

    public function show(string $roleSlug, VaccineRequest $vaccineRequest): View
    {
        $vaccineRequest->load([
            'village:id,name',
            'requester:id,first_name,middle_name,last_name,email',
            'status:id,key,value,label',
            'items.vaccine:vaccine_id,vaccine_name',
        ]);

        return view('vaccine-requests.show', [
            'vaccineRequest' => $vaccineRequest,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Request ID', 'Health Worker', 'Email', 'Village', 'Vaccines', 'Requested Doses', 'Required Date', 'Status']);

            $this->filteredRequests($filters)
                ->orderBy('request_id')
                ->chunkById(500, function ($requests) use ($output): void {
                    foreach ($requests as $vaccineRequest) {
                        fputcsv($output, [
                            'REQ-'.str_pad((string) $vaccineRequest->request_id, 5, '0', STR_PAD_LEFT),
                            $this->csvCell($vaccineRequest->requester?->name),
                            $this->csvCell($vaccineRequest->requester?->email),
                            $this->csvCell($vaccineRequest->village?->name),
                            $this->csvCell($vaccineRequest->items->pluck('vaccine.vaccine_name')->filter()->join(', ')),
                            $vaccineRequest->items->sum('requested_quantity'),
                            $vaccineRequest->needed_by_date?->toDateString(),
                            $this->csvCell($this->statusLabel($vaccineRequest)),
                        ]);
                    }
                }, 'request_id', 'request_id');

            fclose($output);
        }, 'vaccine-requests-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'village_id' => ['nullable', 'integer', 'exists:wards,id'],
            'vaccine_id' => ['nullable', 'integer', 'exists:vaccines,vaccine_id'],
            'status' => ['nullable', 'string', 'max:50'],
            'needed_by' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }

    private function filteredRequests(array $filters): Builder
    {
        $query = VaccineRequest::query()->with([
            'village:id,name',
            'requester:id,first_name,middle_name,last_name,email',
            'status:id,key,value,label',
            'items.vaccine:vaccine_id,vaccine_name',
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $requestId = preg_replace('/^REQ-?/i', '', $search);

            $query->where(function (Builder $query) use ($search, $requestId): void {
                if ($requestId !== '' && ctype_digit($requestId)) {
                    $query->where('request_id', (int) $requestId)
                        ->orWhereHas('requester', function (Builder $requesterQuery) use ($search): void {
                            $this->searchRequester($requesterQuery, $search);
                        });
                } else {
                    $query->whereHas('requester', function (Builder $requesterQuery) use ($search): void {
                        $this->searchRequester($requesterQuery, $search);
                    });
                }
            });
        }

        if (! empty($filters['village_id'])) {
            $query->where('village_id', $filters['village_id']);
        }

        if (! empty($filters['vaccine_id'])) {
            $query->whereHas('items', fn (Builder $itemsQuery) => $itemsQuery->where('vaccine_id', $filters['vaccine_id']));
        }

        if (! empty($filters['status'])) {
            $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery->where('key', $filters['status']));
        }

        if (! empty($filters['needed_by'])) {
            $query->whereDate('needed_by_date', $filters['needed_by']);
        }

        return $query;
    }

    private function searchRequester(Builder $query, string $search): void
    {
        $like = "%{$search}%";
        $query->where(function (Builder $query) use ($like): void {
            $query->where('first_name', 'like', $like)
                ->orWhere('middle_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    private function statusCounts()
    {
        return DB::table('vaccine_requests')
            ->leftJoin('master_data_items', 'vaccine_requests.status_value_id', '=', 'master_data_items.id')
            ->select('master_data_items.key')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('master_data_items.key')
            ->get()
            ->mapWithKeys(fn ($row) => [strtolower($row->key ?? 'unassigned') => (int) $row->total]);
    }

    private function statusOptions()
    {
        $options = collect(self::DEFAULT_STATUSES);
        $usedStatusIds = DB::table('vaccine_requests')
            ->whereNotNull('status_value_id')
            ->select('status_value_id');

        MasterDataItem::query()
            ->whereIn('id', $usedStatusIds)
            ->orderBy('sort_order')
            ->get(['key', 'value', 'label'])
            ->each(function (MasterDataItem $item) use ($options): void {
                $key = strtolower($item->key);
                $options->put($key, $item->label ?: $item->value ?: Str::headline($key));
            });

        return $options->sortKeys();
    }

    private function statusLabel(VaccineRequest $vaccineRequest): string
    {
        $status = $vaccineRequest->status;

        return $status?->label ?: $status?->value ?: ($status?->key ? Str::headline($status->key) : 'Unassigned');
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
