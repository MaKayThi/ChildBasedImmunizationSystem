<?php

namespace App\Services;

use App\Contracts\VaccinationRecordInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    public function storeVaccinationRecord(
        array $data,
        int $userId,
        Collection $wardIds
    ) {
        return DB::transaction(function () use ($data, $userId, $wardIds) {
            $childId = (int) $data['child_id'];
            $vaccineId = (int) $data['vaccine_id'];
            $doseNumber = (int) $data['dose_number'];

            // Confirm the child belongs to an assigned village.
            if (! $this->vaccinationRecordRepository->childIsAssigned(
                $childId,
                $wardIds
            )) {
                throw ValidationException::withMessages([
                    'child_id' => 'You cannot record vaccinations for a child outside your assigned villages.',
                ]);
            }

            // Prevent duplicate vaccination records.
            if ($this->vaccinationRecordRepository->vaccinationRecordExists(
                $childId,
                $vaccineId,
                $doseNumber
            )) {
                throw ValidationException::withMessages([
                    'dose_number' => 'This vaccination dose has already been recorded.',
                ]);
            }

            // Set the authenticated Health Worker on the server.
            $data['administered_by_user_id'] = $userId;
            $data['created_at'] = now();

            // Complete the matching schedule and retrieve its ID.
        $scheduleId = $this->vaccinationRecordRepository
            ->completeMatchingSchedule(
                $childId,
                $vaccineId,
                $doseNumber
            );

        // Link the vaccination record to its schedule.
        $data['schedule_id'] = $scheduleId;

        // Create the vaccination record.
        $record = $this->vaccinationRecordRepository
            ->createVaccinationRecord($data);
           
            

            return $record;
        });
    }
}
