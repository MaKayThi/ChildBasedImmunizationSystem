<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VaccineStockBatch;

class VaccineStockBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function create(User $user): bool
    {
        return $user->can('manage master data');
    }
}