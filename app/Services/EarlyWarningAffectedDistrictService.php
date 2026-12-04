<?php

namespace App\Services;

use App\Models\EarlyWarning;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EarlyWarningAffectedDistrictService
{
    /** @return array<string, array{code: string, name: string, province: string}> */
    public function catalog(IrbiDistrictMapService $irbiDistrictMap): array
    {
        $catalog = [];
        foreach ($irbiDistrictMap->featureCollection(2025)['features'] ?? [] as $feature) {
            $properties = $feature['properties'] ?? [];
            $code = trim((string) ($properties['district_code'] ?? ''));
            $name = trim((string) ($properties['district_name'] ?? ''));
            $province = trim((string) ($properties['province_name'] ?? ''));
            if ($code !== '' && $name !== '' && $province !== '') {
                $catalog[$code] = ['code' => $code, 'name' => $name, 'province' => $province];
            }
        }

        return $catalog;
    }

    /** @param array<int, string> $districtCodes */
    public function attach(EarlyWarning $warning, array $districtCodes, array $catalog): void
    {
        validator(['district_codes' => $districtCodes], [
            'district_codes' => ['required', 'array', 'min:1', 'max:514'],
            'district_codes.*' => [
                'required', 'string', 'distinct', Rule::in(array_keys($catalog)),
                Rule::unique('early_warning_affected_districts', 'district_code')
                    ->where('early_warning_id', $warning->getKey()),
            ],
        ])->validate();

        DB::transaction(function () use ($warning, $districtCodes, $catalog): void {
            foreach ($districtCodes as $code) {
                $district = $catalog[$code];
                $warning->affectedDistricts()->create([
                    'district_code' => $code,
                    'district_name' => $district['name'],
                    'province_name' => $district['province'],
                ]);
            }
        });
    }

    public function detach(EarlyWarning $warning, string $districtCode): void
    {
        $association = $warning->affectedDistricts()->where('district_code', $districtCode)->first();
        if ($association === null) {
            throw ValidationException::withMessages(['district_code' => 'Asosiasi wilayah tidak ditemukan.']);
        }
        $association->delete();
    }
}
