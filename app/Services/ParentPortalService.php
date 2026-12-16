<?php

namespace App\Services;

use App\Contracts\ParentPortalInterface;
use App\Models\Child;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ParentPortalService extends Common
{
    private ParentPortalInterface $parentPortalRepository;

    public function __construct(ParentPortalInterface $repository)
    {
        $this->parentPortalRepository = $repository;

        parent::__construct($repository);
    }

    public function childrenForParent(int $parentId): array
    {
        return [
            'children' => $this->parentPortalRepository->childrenForParent($parentId),
            'registrations' => $this->parentPortalRepository->registrationsForParent($parentId),
            'notificationCount' => $this->parentPortalRepository->notificationCount($parentId),
        ];
    }

    public function findChildForParent(int $parentId, int $childId): ?Child
    {
        return $this->parentPortalRepository->findChildForParent($parentId, $childId);
    }

    public function schedulesForParent(int $parentId): LengthAwarePaginator
    {
        return $this->parentPortalRepository->schedulesForParent($parentId);
    }

    public function vaccinationSessionsForParent(int $parentId): array
    {
        return $this->parentPortalRepository->vaccinationSessionsForParent($parentId);
    }

    public function historyForParent(int $parentId): LengthAwarePaginator
    {
        return $this->parentPortalRepository->historyForParent($parentId);
    }

    public function notificationsForParent(int $parentId): LengthAwarePaginator
    {
        return $this->parentPortalRepository->notificationsForParent($parentId);
    }

    public function notificationCount(int $parentId): int
    {
        return $this->parentPortalRepository->notificationCount($parentId);
    }

    public function markNotificationAsRead(int $parentId, int $notificationId): bool
    {
        return $this->parentPortalRepository->markNotificationAsRead(
            $parentId,
            $notificationId
        );
    }
}
