<?php

namespace App\Services;

use App\Contracts\MyVaccineRequestInterface;
use App\Models\User;
use App\Models\VaccineRequest;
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

    public function __construct(MyVaccineRequestInterface $repository)
    {
        parent::__construct($repository);
        $this->requestRepository = $repository;
    }

    public function indexData(User $user, array $filters): array
    {
        return $this->requestRepository->indexData(
            (int) $user->getKey(),
            $filters
        );
    }

    public function createData(User $user): array
    {
        return $this->requestRepository->createData(
            (int) $user->getKey()
        );
    }

    public function createRequest(array $data, User $user): VaccineRequest
    {
        $userId = (int) $user->getKey();
        $wardIds = $this->requestRepository->activeWardIds($userId);

        if (! $wardIds->contains((int) $data['village_id'])) {
            throw ValidationException::withMessages([
                'village_id' => 'Select one of your currently assigned villages.',
            ]);
        }

        $pendingStatus = $this->requestRepository->findPendingStatus();

        if (! $pendingStatus) {
            throw new RuntimeException(
                'The Pending vaccine request status is not configured.'
            );
        }

        return $this->requestRepository->createRequest(
            $data,
            $userId,
            (int) $pendingStatus->getKey()
        );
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
