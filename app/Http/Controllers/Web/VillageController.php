<?php

namespace App\Http\Controllers\Web;

use App\Models\State;
use App\Models\Township;
use App\Models\UserAddress;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VillageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'township_id' => ['nullable', 'integer', 'exists:townships,id'],
        ]);

        return view('villages.index', [
            'villages' => $this->filteredVillages($filters)
                ->with(['township.district.state'])
                ->withCount('userAddresses')
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString(),
            'townships' => Township::query()
                ->with('district.state')
                ->orderBy('name')
                ->get(),
            'filters' => $filters,
            'stats' => [
                'villages' => Ward::query()->count(),
                'townships' => Township::query()->whereHas('wards')->count(),
                'states' => State::query()->whereHas('districts.townships.wards')->count(),
                'address_linked' => UserAddress::query()->distinct('ward_id')->count('ward_id'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('villages.create', [
            'townships' => Township::query()
                ->with('district.state')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'name' => ['required', 'string', 'max:255'],
            'name_local' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);

        $township = Township::query()->findOrFail($validated['township_id']);
        $township->wards()->create([
            'source_id' => 'manual-'.Str::uuid(),
            'name' => $validated['name'],
            'name_local' => $validated['name_local'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
        ]);

        return redirect()
            ->route('role.villages.index')
            ->with('success', 'Village added successfully.');
    }

    public function show(Ward $ward): View
    {
        return view('villages.show', [
            'village' => $ward->load(['township.district.state'])->loadCount('userAddresses'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'township_id' => ['nullable', 'integer', 'exists:townships,id'],
        ]);

        $query = DB::table('wards')
            ->join('townships', 'townships.id', '=', 'wards.township_id')
            ->join('districts', 'districts.id', '=', 'townships.district_id')
            ->join('states', 'states.id', '=', 'districts.state_id')
            ->select([
                'wards.source_id',
                'wards.name',
                'wards.name_local',
                'states.name as state_name',
                'districts.name as district_name',
                'townships.name as township_name',
            ])
            ->when($filters['township_id'] ?? null, fn ($query, $townshipId) => $query->where('wards.township_id', $townshipId))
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

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Village ID', 'Village name', 'Local name', 'State', 'District', 'Township']);

            foreach ($query->cursor() as $village) {
                fputcsv($output, [
                    $village->source_id,
                    $village->name,
                    $village->name_local,
                    $village->state_name,
                    $village->district_name,
                    $village->township_name,
                ]);
            }

            fclose($output);
        }, 'cbims-villages.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array{search?: string|null, township_id?: int|null}  $filters
     * @return Builder<Ward>
     */
    private function filteredVillages(array $filters): Builder
    {
        return Ward::query()
            ->when($filters['township_id'] ?? null, fn (Builder $query, string|int $townshipId) => $query->where('township_id', $townshipId))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('name_local', 'like', "%{$search}%")
                        ->orWhere('source_id', 'like', "%{$search}%")
                        ->orWhereHas('township', fn (Builder $township) => $township->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('township.district', fn (Builder $district) => $district->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('township.district.state', fn (Builder $state) => $state->where('name', 'like', "%{$search}%"));
                });
            });
    }
}
