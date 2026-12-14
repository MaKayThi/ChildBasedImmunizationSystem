<?php

namespace App\Services;

use App\Contracts\VaccinationRecordInterface;
use App\Models\VaccinationRecord;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class VaccinationRecordService extends Common
{
    protected VaccinationRecordInterface $vaccinationRecordRepository;

    public function __construct(VaccinationRecordInterface $repository)
    {
        parent::__construct($repository);

        $this->vaccinationRecordRepository = $repository;
    }

    public function activeWardIds(int $userId): Collection
    {
        return $this->vaccinationRecordRepository->activeWardIds($userId);
    }

    public function getAssignedVillages(Collection $wardIds): Collection
    {
        return $this->vaccinationRecordRepository->getAssignedVillages($wardIds);
    }

    public function childIsAssigned(int $childId, Collection $wardIds): bool
    {
        return $this->vaccinationRecordRepository->childIsAssigned(
            $childId,
            $wardIds
        );
    }

    public function getCreateFormData(Collection $wardIds): array
    {
        return $this->vaccinationRecordRepository->getCreateFormData($wardIds);
    }

    public function getRecords(Collection $wardIds, array $filters = [])
    {
        return $this->vaccinationRecordRepository->getRecords(
            $wardIds,
            $filters
        );
    }

    public function getRecordStats(Collection $wardIds): array
    {
        return $this->vaccinationRecordRepository->getRecordStats($wardIds);
    }

    public function getExportRecords(
        Collection $wardIds,
        array $filters = []
    ): Collection {
        return $this->vaccinationRecordRepository->getExportRecords(
            $wardIds,
            $filters
        );
    }

    public function getExportRows(Collection $wardIds, array $filters = []): array
    {
        return $this->getExportRecords($wardIds, $filters)
            ->map(function ($record): array {
                $guardian = $record->child?->guardian;
                $village = $guardian?->ward;

                if ($guardian && $guardian->ward_id === null) {
                    $village = $guardian->user?->userAddresses
                        ?->first()?->ward;
                }

                return [
                    $record->child_id,
                    $record->child?->full_name ?? '',
                    $village?->name ?? '',
                    $record->vaccine?->vaccine_name ?? '',
                    $record->dose_number,
                    $record->administered_at?->format('Y-m-d') ?? '',
                    $record->administeredBy?->name ?? '',
                    $record->verified_by_user_id ? 'Verified' : 'Recorded',
                ];
            })
            ->all();
    }

    public function storeVaccinationRecord(
        array $data,
        int $userId,
        Collection $wardIds
    ): ?VaccinationRecord {
        $childId = (int) $data['child_id'];
        $vaccineId = (int) $data['vaccine_id'];
        $doseNumber = (int) $data['dose_number'];

        if (! $this->vaccinationRecordRepository->childIsAssigned($childId, $wardIds)) {
            return null;
        }

        if (! $this->vaccinationRecordRepository->vaccineHasAvailableStock($vaccineId)) {
            throw ValidationException::withMessages([
                'vaccine_id' => 'This vaccine has no available stock.',
            ]);
        }

        if ($this->vaccinationRecordRepository->vaccinationRecordExists(
            $childId,
            $vaccineId,
            $doseNumber
        )) {
            throw ValidationException::withMessages([
                'dose_number' => 'This vaccination dose has already been recorded.',
            ]);
        }

        $data['administered_by_user_id'] = $userId;
        $data['created_at'] = now();

        return $this->vaccinationRecordRepository
            ->storeVaccinationRecord($data, $userId);
    }
}
