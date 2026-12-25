<?php

namespace App\Services;

use App\Contracts\MyVaccineRequestInterface;
use App\Models\User;
use App\Models\VaccineRequest;
use App\Models\VaccinationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Illuminate\Support\Str;

class MyVaccineRequestService extends Common
{
    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'shipped' => 'Shipped',
        'received' => 'Received',
        'rejected' => 'Rejected',
    ];

    protected MyVaccineRequestInterface $requestRepository;
    private MyVaccinationSessionService $vaccinationSessionService;

    public function __construct(
        MyVaccineRequestInterface $repository,
        MyVaccinationSessionService $vaccinationSessionService
    )
    {
        parent::__construct($repository);
        $this->requestRepository = $repository;
        $this->vaccinationSessionService = $vaccinationSessionService;
    }

    public function indexData(User $user, array $filters): array
    {
        return $this->requestRepository->indexData(
            (int) $user->getKey(),
            $filters
        );
    }

    public function createData(User $user, ?int $sessionId = null): array
    {
        $data = $this->requestRepository->createData(
            (int) $user->getKey()
        );

        $data += [
            'selectedSession' => null,
            'sessionSelectionError' => null,
            'requestItems' => [],
            'requestSummary' => [
                'target_children_count' => 0,
                'vaccine_types_count' => 0,
                'total_required_doses' => 0,
                'total_requested_doses' => 0,
            ],
        ];

        if ($sessionId === null) {
            return $data;
        }

        $session = $data['sessions']->firstWhere('session_id', $sessionId);
        if (! $session) {
            return array_merge($data, [
                'sessionSelectionError' => 'This session is no longer eligible. Choose an eligible vaccination session.',
            ]);
        }

        $requestPlan = $this->buildRequestPlan($session, $user);

        return array_merge($data, [
            'selectedSession' => $session,
            'requestItems' => $requestPlan['items'],
            'requestSummary' => $requestPlan['summary'],
        ]);
    }

    public function createRequest(array $data, User $user): VaccineRequest
    {
        $userId = (int) $user->getKey();

        return DB::transaction(function () use ($data, $user, $userId): VaccineRequest {
            $session = $this->requestRepository->findRequestableSession(
                (int) $data['session_id'],
                $userId,
                true
            );

            if (! $session) {
                throw ValidationException::withMessages([
                    'session_id' => 'Select an eligible vaccination session that has not already been requested.',
                ]);
            }

            $requestPlan = $this->buildRequestPlan($session, $user);
            if ($requestPlan['items']->isEmpty()) {
                throw ValidationException::withMessages([
                    'session_id' => 'This session has no outstanding vaccine doses to request.',
                ]);
            }

            if ($requestPlan['summary']['total_requested_doses'] <= 0) {
                throw ValidationException::withMessages([
                    'session_id' => 'Available village stock already covers all outstanding doses for this session.',
                ]);
            }

            $pendingStatus = $this->requestRepository->findPendingStatus();
            if (! $pendingStatus) {
                throw new RuntimeException(
                    'The Pending vaccine request status is not configured.'
                );
            }

            return $this->requestRepository->createRequest([
                'session_id' => (int) $session->session_id,
                'village_id' => (int) $session->village_id,
                'target_children_count' => $requestPlan['summary']['target_children_count'],
                'needed_by_date' => $session->session_date->toDateString(),
                'vaccines' => $requestPlan['items']->all(),
                'notes' => $data['notes'] ?? null,
            ], $userId, (int) $pendingStatus->getKey());
        });
    }

    private function buildRequestPlan(
        VaccinationSession $session,
        User $user
    ): array {
        $requirements = $this->vaccinationSessionService
            ->getVaccineRequestRequirements($session, $user);
        $vaccineIds = collect($requirements['vaccines'])
            ->pluck('vaccine_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $availableStock = $this->requestRepository->availableStockByVaccine(
            (int) $session->village_id,
            $vaccineIds
        );
        $items = collect($requirements['vaccines'])
            ->filter(fn (array $vaccine): bool => $vaccine['required_doses'] > 0)
            ->map(fn (array $vaccine): array => [
                'vaccine_id' => $vaccine['vaccine_id'],
                'vaccine_name' => $vaccine['vaccine_name'],
                'children_requiring_count' => $vaccine['children_requiring_count'],
                'required_doses' => $vaccine['required_doses'],
                'available_stock' => $availableStock[$vaccine['vaccine_id']] ?? 0,
                'requested_quantity' => max(
                    $vaccine['required_doses']
                        - ($availableStock[$vaccine['vaccine_id']] ?? 0),
                    0
                ),
            ])
            ->values();

        return [
            'items' => $items,
            'summary' => [
                'target_children_count' => $requirements['target_children_count'],
                'vaccine_types_count' => $items->count(),
                'total_required_doses' => $items->sum('required_doses'),
                'total_requested_doses' => $items->sum('requested_quantity'),
            ],
        ];
    }

    public function findRequest(int $requestId): VaccineRequest
    {
        return $this->requestRepository->findRequest($requestId);
    }

    public function receiveRequest(
        int $requestId,
        array $receivedQuantities,
        User $user
    ): VaccineRequest
    {
        $request = $this->requestRepository->findRequest($requestId);
        if (! $this->requestRepository->activeWardIds((int) $user->getKey())
            ->contains((int) $request->village_id)) {
            throw ValidationException::withMessages([
                'request' => 'This request belongs to a village that is no longer assigned to you.',
            ]);
        }

        return $this->requestRepository->receiveRequest(
            $requestId,
            (int) $user->getKey(),
            $receivedQuantities
        );
    }

    public function stockData(User $user, array $filters): array
    {
        $userId = (int) $user->getKey();
        $wardIds = $this->requestRepository->activeWardIds($userId);

        if (! empty($filters['village_id']) && ! $wardIds->contains((int) $filters['village_id'])) {
            throw ValidationException::withMessages([
                'village_id' => 'Select one of your currently assigned villages.',
            ]);
        }

        return $this->requestRepository->stockData($userId, $filters);
    }

    public function exportRows(User $user, array $filters): LazyCollection
    {
        $userId = (int) $user->getKey();

        return LazyCollection::make(function () use ($userId, $filters) {
            $afterId = 0;
            $limit = 500;

            do {
                $requests = $this->requestRepository->exportChunk(
                    $userId,
                    $filters,
                    $afterId,
                    $limit
                );

                foreach ($requests as $vaccineRequest) {
                    yield $this->exportRow($vaccineRequest);
                }

                if ($requests->isEmpty()) {
                    break;
                }

                $afterId = (int) $requests->last()->request_id;
            } while ($requests->count() === $limit);
        });
    }

    private function exportRow(VaccineRequest $vaccineRequest): array
    {
        return [
            'REQ-'.str_pad((string) $vaccineRequest->request_id, 3, '0', STR_PAD_LEFT),
            $vaccineRequest->created_at?->format('d M Y'),
            $this->csvCell($vaccineRequest->village?->name),
            $this->csvCell($vaccineRequest->items->pluck('vaccine.vaccine_name')->filter()->join(', ')),
            $vaccineRequest->items->pluck('requested_quantity')->join(', '),
            $vaccineRequest->items
                ->map(fn ($item) => $item->approved_quantity ?? '—')
                ->join(', '),
            $this->csvCell($this->statusLabel($vaccineRequest)),
        ];
    }

    private function statusLabel(VaccineRequest $vaccineRequest): string
    {
        $status = $vaccineRequest->status;

        return $status?->label
            ?: $status?->value
            ?: ($status?->key ? Str::headline($status->key) : 'Pending');
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
