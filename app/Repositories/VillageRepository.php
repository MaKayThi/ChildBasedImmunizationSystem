<?php

namespace App\Repositories;

use App\Contracts\VillageInterface;
use App\Models\State;
use App\Models\Township;
use App\Models\UserAddress;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VillageRepository extends BaseRepository implements VillageInterface
{
    public function __construct()
    {
        parent::__construct('Ward');
    }

    public function villagesForIndex(array $filters): LengthAwarePaginator
    {
        return $this->getModelInstance()
            ->newQuery()
            ->with([...$this->getEagerLoads(), 'parentArea'])
            ->when(
                $filters['township_id'] ?? null,
                fn ($query, $townshipId) => $query->where('township_id', $townshipId)
            )
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('name_local', 'like', "%{$search}%")
                        ->orWhere('source_id', 'like', "%{$search}%")
                        ->orWhereHas('township', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('township.district', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('township.district.state', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->withCount('userAddresses')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();
    }

    public function townshipsForVillage(): EloquentCollection
    {
    return Township::query()
        ->with(config('eager.models.' . Township::class . '.eager_load', []))
        ->orderBy('name')
        ->get();
    }

    public function villageStats(): array
    {
        return [
            'villages' => Ward::query()->count(),
            'townships' => Township::query()->whereHas('wards')->count(),
            'states' => State::query()->whereHas('districts.townships.wards')->count(),
            'address_linked' => UserAddress::query()->distinct('ward_id')->count('ward_id'),
        ];
    }

    public function createVillage(array $data): Ward
    {
        $township = Township::query()->findOrFail($data['township_id']);
        $parentArea = $township->wards()
            ->whereNull('parent_ward_id')
            ->findOrFail($data['parent_ward_id']);

        return $township->wards()->create([
            'source_id' => 'manual-' . Str::uuid(),
            'parent_ward_id' => $parentArea->getKey(),
            'name' => $data['name'],
            'name_local' => $data['name_local'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
        ]);
    }

    public function villageDetails(Ward $village): Ward
    {
    return $village
        ->load($this->getEagerLoads())
        ->load('parentArea')
        ->loadCount('userAddresses');
    }

    public function villagesForExport(array $filters): QueryBuilder
    {
        return DB::table('wards')
            ->join('townships', 'townships.id', '=', 'wards.township_id')
            ->leftJoin('wards as parent_areas', 'parent_areas.id', '=', 'wards.parent_ward_id')
            ->join('districts', 'districts.id', '=', 'townships.district_id')
            ->join('states', 'states.id', '=', 'districts.state_id')
            ->select([
                'wards.source_id',
                'wards.name',
                'wards.name_local',
                'parent_areas.name as parent_area_name',
                'states.name as state_name',
                'districts.name as district_name',
                'townships.name as township_name',
            ])
            ->when(
                $filters['township_id'] ?? null,
                fn ($query, $townshipId) => $query->where('wards.township_id', $townshipId)
            )
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('wards.name', 'like', "%{$search}%")
                        ->orWhere('wards.name_local', 'like', "%{$search}%")
                        ->orWhere('wards.source_id', 'like', "%{$search}%")
                        ->orWhere('townships.name', 'like', "%{$search}%")
                        ->orWhere('districts.name', 'like', "%{$search}%")
                        ->orWhere('states.name', 'like', "%{$search}%");
                });
            })
            ->orderBy('wards.id');
    }
}
