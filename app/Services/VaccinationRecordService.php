<?php

namespace App\Services;

use App\Contracts\VaccinationRecordInterface;
use App\Models\VaccinationRecord;
use Illuminate\Support\Collection;
use Illuminate\Database\QueryException;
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
                    $record->verified_by_user_id ? 'Verified' : 'Unverified',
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

        $villageId = $this->vaccinationRecordRepository
            ->assignedVillageIdForChild($childId, $wardIds);
        if ($villageId === null) {
            throw ValidationException::withMessages([
                'child_id' => 'The child does not have a current village assignment for this stock.',
            ]);
        }

        if (! empty($data['session_id'])) {
            $sessionVillageId = $this->vaccinationRecordRepository
                ->assignedSessionVillageId((int) $data['session_id'], $wardIds);
            if ($sessionVillageId === null || $sessionVillageId !== $villageId) {
                throw ValidationException::withMessages([
                    'session_id' => 'Select a vaccination session in the child’s assigned village.',
                ]);
            }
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
        $data['village_id'] = $villageId;
        $data['created_at'] = now();

        try {
            return $this->vaccinationRecordRepository
                ->storeVaccinationRecord($data, $userId);
        } catch (QueryException $exception) {
            $message = $exception->getMessage();
            $duplicateDoseConstraint = str_contains(
                $message,
                'vaccination_records_child_vaccine_dose_unique'
            ) || (
                str_contains($message, 'vaccination_records.child_id')
                && str_contains($message, 'vaccination_records.vaccine_id')
                && str_contains($message, 'vaccination_records.dose_number')
            );

            if (! $duplicateDoseConstraint) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'dose_number' => 'This vaccination dose has already been recorded.',
            ]);
        }
    }
}
