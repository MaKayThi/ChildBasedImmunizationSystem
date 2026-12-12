<?php

namespace App\Contracts;

use App\Models\VaccineRequest;
use Illuminate\Database\Eloquent\Builder;

interface VaccineRequestInterface extends BaseInterface
{
    public function requestsForIndex(array $filters): array;

    public function findRequest(int $requestId): VaccineRequest;

    public function requestsForExport(array $filters): Builder;

    public function approveRequest(int $requestId, array $approvedQuantities): VaccineRequest;

    public function rejectRequest(int $requestId, string $reason): VaccineRequest;

    public function dispatchRequest(int $requestId, int $performedByUserId): VaccineRequest;
}
