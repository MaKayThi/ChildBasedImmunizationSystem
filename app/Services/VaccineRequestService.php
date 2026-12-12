<?php

namespace App\Services;

use App\Contracts\VaccineRequestInterface;
use App\Models\VaccineRequest;
use Illuminate\Database\Eloquent\Builder;

class VaccineRequestService extends Common
{
    private VaccineRequestInterface $vaccineRequestRepository;

    public function __construct(VaccineRequestInterface $repository)
    {
        parent::__construct($repository);

        $this->vaccineRequestRepository = $repository;
    }

    public function requestsForIndex(array $filters): array
    {
        return $this->vaccineRequestRepository->requestsForIndex($filters);
    }

    public function findRequest(int $requestId): VaccineRequest
    {
        return $this->vaccineRequestRepository->findRequest($requestId);
    }

    public function requestsForExport(array $filters): Builder
    {
        return $this->vaccineRequestRepository->requestsForExport($filters);
    }

    public function approveRequest(
        int $requestId,
        array $approvedQuantities
    ): VaccineRequest {
        return $this->vaccineRequestRepository->approveRequest(
            $requestId,
            $approvedQuantities
        );
    }

    public function rejectRequest(
        int $requestId,
        string $reason
    ): VaccineRequest {
        return $this->vaccineRequestRepository->rejectRequest(
            $requestId,
            $reason
        );
    }

    public function dispatchRequest(
        int $requestId,
        int $performedByUserId
    ): VaccineRequest {
        return $this->vaccineRequestRepository->dispatchRequest(
            $requestId,
            $performedByUserId
        );
    }
}
