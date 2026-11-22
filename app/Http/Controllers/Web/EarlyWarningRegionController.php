<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EarlyWarning;
use App\Services\EarlyWarningAffectedDistrictService;
use App\Services\IrbiDistrictMapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EarlyWarningRegionController extends Controller
{
    public function index(Request $request, IrbiDistrictMapService $irbiDistrictMap, EarlyWarningAffectedDistrictService $districtService): View
    {
        $validated = $request->validate([
            'warning_id' => ['nullable', 'integer', Rule::exists('early_warnings', 'id')],
            'search' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
        ]);
        $catalog = $districtService->catalog($irbiDistrictMap);
        $warnings = EarlyWarning::query()
            ->with('affectedDistricts')
            ->latest('created_at')
            ->get();
        $selectedWarning = isset($validated['warning_id'])
            ? $warnings->firstWhere('id', (int) $validated['warning_id'])
            : $warnings->first();
        $districts = collect($catalog)->values();
        $search = trim($validated['search'] ?? '');
        $provinceFilter = $validated['province'] ?? '';

        if ($search !== '') {
            $districts = $districts->filter(static fn (array $district): bool => str_contains(mb_strtolower($district['name']), mb_strtolower($search))
                || str_contains(mb_strtolower($district['province']), mb_strtolower($search))
            );
        }

        if ($provinceFilter !== '') {
            $districts = $districts->where('province', $provinceFilter);
        }

        $provinces = collect($catalog)
            ->pluck('province')
            ->unique()
            ->sort()
            ->values();
        $linkedCodes = $selectedWarning?->affectedDistricts->pluck('district_code')->all() ?? [];
        $availableDistricts = $districts->reject(static fn (array $district): bool => in_array($district['code'], $linkedCodes, true))->values();

        return view('operational-dashboard.warning-regions', [
            'warnings' => $warnings,
            'selectedWarning' => $selectedWarning,
            'districts' => $availableDistricts,
            'provinces' => $provinces,
            'search' => $search,
            'provinceFilter' => $provinceFilter,
        ]);
    }

    public function store(Request $request, EarlyWarning $earlyWarning, IrbiDistrictMapService $irbiDistrictMap, EarlyWarningAffectedDistrictService $districtService): RedirectResponse
    {
        $validated = $request->validate(['district_codes' => ['required', 'array', 'min:1', 'max:514']]);
        $districtService->attach($earlyWarning, $validated['district_codes'], $districtService->catalog($irbiDistrictMap));

        return redirect()
            ->route('operational.warning-regions.index', ['warning_id' => $earlyWarning->getKey()])
            ->with('success', 'Wilayah terdampak berhasil ditambahkan.');
    }

    public function destroy(EarlyWarning $earlyWarning, string $districtCode, EarlyWarningAffectedDistrictService $districtService): RedirectResponse
    {
        $districtService->detach($earlyWarning, $districtCode);

        return redirect()
            ->route('operational.warning-regions.index', ['warning_id' => $earlyWarning->getKey()])
            ->with('success', 'Asosiasi wilayah berhasil dihapus. Peringatan tetap tersimpan.');
    }
}
