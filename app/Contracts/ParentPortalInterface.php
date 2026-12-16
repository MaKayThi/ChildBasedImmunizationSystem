<?php

namespace App\Contracts;

use App\Models\Child;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ParentPortalInterface extends BaseInterface
{
    public function childrenForParent(int $parentId): Collection;

    public function registrationsForParent(int $parentId): Collection;

    public function findChildForParent(int $parentId, int $childId): ?Child;

    public function schedulesForParent(int $parentId): LengthAwarePaginator;

    public function vaccinationSessionsForParent(int $parentId): array;

    public function historyForParent(int $parentId): LengthAwarePaginator;

    public function notificationsForParent(int $parentId): LengthAwarePaginator;

    public function notificationCount(int $parentId): int;

    public function markNotificationAsRead(int $parentId, int $notificationId): bool;
}
