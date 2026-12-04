<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EarlyWarningResource;
use App\Models\EarlyWarning;
use App\Models\EarlyWarningSource;
use App\Services\EarlyWarningAffectedDistrictService;
use App\Services\IrbiDistrictMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminEarlyWarningController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:40'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $warnings = EarlyWarning::query()->with(['sourceMetadata', 'affectedDistricts'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($builder) => $builder
                ->where('title', 'like', '%'.$search.'%')->orWhere('affected_area', 'like', '%'.$search.'%')))
            ->orderByDesc(EarlyWarningSource::query()->select('source_published_at')->whereColumn('early_warning_id', 'early_warnings.id'))
            ->orderByDesc('id')->paginate($filters['per_page'] ?? 20);

        return response()->json($warnings->through(fn (EarlyWarning $warning): array => $this->serialize($warning)));
    }

    public function show(EarlyWarning $earlyWarning): JsonResponse
    {
        $earlyWarning->load(['sourceMetadata', 'affectedDistricts']);

        return response()->json(['data' => $this->serialize($earlyWarning)]);
    }

    public function districts(EarlyWarning $earlyWarning, Request $request, EarlyWarningAffectedDistrictService $districtService, IrbiDistrictMapService $map): JsonResponse
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:120'], 'province' => ['nullable', 'string', 'max:120']]);
        $catalog = collect($districtService->catalog($map))->values()
            ->when($filters['search'] ?? null, fn ($items, $search) => $items->filter(fn ($item) => str_contains(mb_strtolower($item['name']), mb_strtolower($search)) || str_contains(mb_strtolower($item['province']), mb_strtolower($search))))
            ->when($filters['province'] ?? null, fn ($items, $province) => $items->where('province', $province))->values();
        $linked = $earlyWarning->affectedDistricts()->orderBy('province_name')->orderBy('district_name')->get(['district_code', 'district_name', 'province_name']);

        return response()->json(['data' => ['linked' => $linked, 'available' => $catalog]]);
    }

    public function storeDistricts(EarlyWarning $earlyWarning, Request $request, EarlyWarningAffectedDistrictService $districtService, IrbiDistrictMapService $map): JsonResponse
    {
        $validated = $request->validate([
            'district_codes' => ['required', 'array', 'min:1', 'max:514'],
            'district_codes.*' => ['required', 'string', 'distinct', Rule::in(array_keys($districtService->catalog($map)))],
        ]);
        $districtService->attach($earlyWarning, $validated['district_codes'], $districtService->catalog($map));

        return response()->json(['message' => 'Wilayah terdampak berhasil ditambahkan.', 'data' => $earlyWarning->affectedDistricts()->orderBy('province_name')->orderBy('district_name')->get()], 201);
    }

    public function destroyDistrict(EarlyWarning $earlyWarning, string $districtCode, EarlyWarningAffectedDistrictService $districtService): JsonResponse
    {
        $districtService->detach($earlyWarning, $districtCode);

        return response()->json(['message' => 'Asosiasi wilayah berhasil dihapus.', 'data' => ['warning_id' => $earlyWarning->getKey(), 'district_code' => $districtCode]]);
    }

    /** @return array<string, mixed> */
    private function serialize(EarlyWarning $warning): array
    {
        return [...(new EarlyWarningResource($warning))->resolve(), 'affected_districts' => $warning->affectedDistricts->map(fn ($district): array => [
            'district_code' => $district->district_code, 'district_name' => $district->district_name,
            'province_name' => $district->province_name,
        ])->values()];
    }
}
