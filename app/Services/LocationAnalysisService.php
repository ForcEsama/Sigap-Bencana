<?php

namespace App\Services;

class LocationAnalysisService
{
    public function __construct(
        private readonly LocationService $locationService,
        private readonly AdministrativeLocationResolver $administrativeLocationResolver,
        private readonly LocationBasedWarningService $locationBasedWarningService,
    ) {}

    /** @return array<string, mixed> */
    public function analyze(mixed $latitude, mixed $longitude, int $year = 2025): array
    {
        $coordinates = $this->locationService->validateCoordinates($latitude, $longitude);
        if (! $coordinates['valid']) {
            return [
                'status' => 'invalid_coordinates',
                'coordinates' => $coordinates,
                'administrative_area' => ['status' => 'not_evaluated'],
                'irbi' => ['status' => 'not_evaluated'],
                'warnings' => [
                    'status' => 'not_evaluated',
                    'items' => [],
                    'unmatchable_count' => 0,
                    'unstructured_count' => 0,
                    'reason' => 'invalid_coordinates',
                ],
                'hazard_at_coordinate' => [
                    'status' => 'not_available',
                    'message' => 'Analisis raster InaRISK pada titik belum tersedia melalui endpoint ini.',
                ],
            ];
        }

        $administrativeArea = $this->administrativeLocationResolver->resolve(
            $coordinates['latitude'],
            $coordinates['longitude'],
            $year,
        );
        $districtCode = data_get($administrativeArea, 'district.code');
        $irbi = $administrativeArea['irbi'] ?? [
            'status' => 'unavailable',
            'year' => $year,
            'scope' => 'district_administrative_index',
            'multi_hazard' => ['score' => null, 'risk_class' => null],
            'hazards' => null,
            'source' => null,
            'source_url' => null,
        ];

        return [
            'status' => 'valid_coordinates',
            'coordinates' => [
                'validation_status' => 'valid',
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
            ],
            'administrative_area' => $administrativeArea,
            'irbi' => $irbi,
            'warnings' => $this->locationBasedWarningService->forDistrict(
                is_string($districtCode) ? $districtCode : null,
            ),
            'hazard_at_coordinate' => [
                'status' => 'not_available',
                'message' => 'IRBI menunjukkan indeks administratif kabupaten/kota, bukan risiko pada koordinat GPS. Layer raster InaRISK belum dianalisis pada titik ini.',
            ],
        ];
    }
}
