<?php

namespace App\Contracts;

use App\Models\VaccineRequest;
use App\Models\MasterDataItem;
use App\Models\VaccinationSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface MyVaccineRequestInterface extends BaseInterface
{
    public function activeWardIds(int $userId): \Illuminate\Support\Collection;

    public function indexData(int $userId, array $filters): array;

    public function createData(int $userId): array;

    public function requestableSessions(int $userId): Collection;

    public function findRequestableSession(
        int $sessionId,
        int $userId,
        bool $lockForUpdate = false
    ): ?VaccinationSession;

    public function availableStockByVaccine(int $villageId, array $vaccineIds): array;

    public function findRequest(int $requestId): VaccineRequest;

    public function findPendingStatus(): ?MasterDataItem;

    public function createRequest(array $data, int $userId, int $pendingStatusId): VaccineRequest;

    public function receiveRequest(
        int $requestId,
        int $userId,
        array $receivedQuantities
    ): VaccineRequest;

    public function stockData(
        int $userId,
        array $filters
    ): array;

    public function exportChunk(int $userId, array $filters, int $afterId, int $limit): Collection;
}
