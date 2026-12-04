<?php

namespace App\Services;

use RuntimeException;

class AdministrativeLocationResolver
{
    private const float BOUNDARY_TOLERANCE = 1.0e-9;

    public function __construct(private readonly IrbiDistrictMapService $irbiDistrictMap) {}

    /** @return array<string, mixed> */
    public function resolve(float $latitude, float $longitude, int $year = 2025): array
    {
        try {
            $collection = $this->irbiDistrictMap->featureCollection($year);
        } catch (RuntimeException $exception) {
            return [
                'status' => 'unavailable',
                'district' => null,
                'province' => null,
                'boundary_match' => null,
                'source' => null,
                'source_url' => null,
                'boundary_vintage' => 2025,
                'message' => 'Batas wilayah administratif belum dapat dimuat.',
            ];
        }

        $boundaryVintage = $collection['meta']['boundary_vintage'] ?? 'unverified_snapshot_vintage';

        $matches = [];
        foreach ($collection['features'] ?? [] as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $properties = $feature['properties'] ?? null;
            if (! is_array($properties)) {
                continue;
            }

            $boundaryMatch = $this->geometryMatch(
                $feature['geometry'] ?? null,
                $longitude,
                $latitude,
            );

            if ($boundaryMatch !== null) {
                $matches[] = [
                    'properties' => $properties,
                    'boundary_match' => $boundaryMatch,
                ];
            }
        }

        if (count($matches) > 1) {
            return [
                'status' => 'ambiguous',
                'district' => null,
                'province' => null,
                'boundary_match' => 'multiple_polygons',
                'source' => $collection['meta']['source'] ?? null,
                'source_url' => $collection['meta']['boundary_source_url'] ?? null,
                'boundary_vintage' => $boundaryVintage,
                'message' => 'Koordinat berada pada batas atau irisan lebih dari satu wilayah administratif.',
            ];
        }

        if ($matches === []) {
            return [
                'status' => 'not_found',
                'district' => null,
                'province' => null,
                'boundary_match' => null,
                'source' => $collection['meta']['source'] ?? null,
                'source_url' => $collection['meta']['boundary_source_url'] ?? null,
                'boundary_vintage' => $boundaryVintage,
                'message' => 'Koordinat tidak berada di dalam batas wilayah pada dataset yang tersedia. Ini bukan pernyataan bahwa lokasi aman.',
            ];
        }

        $match = $matches[0];
        $properties = $match['properties'];
        $index = $properties['irbi_'.$year] ?? null;

        return [
            'status' => 'matched',
            'district' => [
                'code' => $properties['district_code'] ?? null,
                'name' => $properties['district_name'] ?? null,
            ],
            'province' => ['name' => $properties['province_name'] ?? null],
            'boundary_match' => $match['boundary_match'],
            'source' => $collection['meta']['source'] ?? null,
            'source_url' => $collection['meta']['boundary_source_url'] ?? null,
            'boundary_vintage' => $boundaryVintage,
            'irbi' => $this->irbiSummary(is_array($index) ? $index : null, $year),
            'interpretation' => 'Wilayah administratif hasil pencarian polygon. Indeks IRBI adalah indeks tingkat kabupaten/kota, bukan tingkat risiko pada koordinat individual.',
        ];
    }

    /** @param array<string, mixed>|null $geometry */
    private function geometryMatch(?array $geometry, float $longitude, float $latitude): ?string
    {
        if (! is_array($geometry)) {
            return null;
        }

        $polygons = match ($geometry['type'] ?? null) {
            'Polygon' => [$geometry['coordinates'] ?? null],
            'MultiPolygon' => $geometry['coordinates'] ?? [],
            default => [],
        };
        $foundBoundary = false;

        foreach ($polygons as $rings) {
            if (! is_array($rings) || ! isset($rings[0]) || ! is_array($rings[0])) {
                continue;
            }

            $outer = $this->pointInRing($longitude, $latitude, $rings[0]);
            if ($outer === 'outside') {
                continue;
            }

            if ($outer === 'boundary') {
                $foundBoundary = true;

                continue;
            }

            $insideHole = false;
            foreach (array_slice($rings, 1) as $hole) {
                if (! is_array($hole)) {
                    continue;
                }

                $holeMatch = $this->pointInRing($longitude, $latitude, $hole);
                if ($holeMatch === 'inside') {
                    $insideHole = true;

                    break;
                }

                if ($holeMatch === 'boundary') {
                    $foundBoundary = true;
                    $insideHole = true;

                    break;
                }
            }

            if (! $insideHole) {
                return 'inside';
            }
        }

        return $foundBoundary ? 'boundary' : null;
    }

    /** @param array<int, mixed> $ring
     * @return 'inside'|'outside'|'boundary'
     */
    private function pointInRing(float $longitude, float $latitude, array $ring): string
    {
        $inside = false;
        $pointCount = count($ring);

        for ($index = 0, $previous = $pointCount - 1; $index < $pointCount; $previous = $index++) {
            $current = $this->position($ring[$index] ?? null);
            $prior = $this->position($ring[$previous] ?? null);

            if ($current === null || $prior === null) {
                continue;
            }

            [$currentLongitude, $currentLatitude] = $current;
            [$priorLongitude, $priorLatitude] = $prior;

            if ($this->isOnSegment(
                $longitude,
                $latitude,
                $priorLongitude,
                $priorLatitude,
                $currentLongitude,
                $currentLatitude,
            )) {
                return 'boundary';
            }

            $crossesLatitude = ($currentLatitude > $latitude) !== ($priorLatitude > $latitude);
            if ($crossesLatitude) {
                $intersectionLongitude = ($priorLongitude - $currentLongitude)
                    * ($latitude - $currentLatitude)
                    / ($priorLatitude - $currentLatitude)
                    + $currentLongitude;

                if ($longitude < $intersectionLongitude) {
                    $inside = ! $inside;
                }
            }
        }

        return $inside ? 'inside' : 'outside';
    }

    /** @return array{float, float}|null */
    private function position(mixed $position): ?array
    {
        if (! is_array($position)
            || ! isset($position[0], $position[1])
            || ! is_numeric($position[0])
            || ! is_numeric($position[1])) {
            return null;
        }

        return [(float) $position[0], (float) $position[1]];
    }

    private function isOnSegment(
        float $longitude,
        float $latitude,
        float $startLongitude,
        float $startLatitude,
        float $endLongitude,
        float $endLatitude,
    ): bool {
        $crossProduct = ($latitude - $startLatitude) * ($endLongitude - $startLongitude)
            - ($longitude - $startLongitude) * ($endLatitude - $startLatitude);
        if (abs($crossProduct) > self::BOUNDARY_TOLERANCE) {
            return false;
        }

        return $longitude >= min($startLongitude, $endLongitude) - self::BOUNDARY_TOLERANCE
            && $longitude <= max($startLongitude, $endLongitude) + self::BOUNDARY_TOLERANCE
            && $latitude >= min($startLatitude, $endLatitude) - self::BOUNDARY_TOLERANCE
            && $latitude <= max($startLatitude, $endLatitude) + self::BOUNDARY_TOLERANCE;
    }

    /** @param array<string, mixed>|null $index
     * @return array<string, mixed>
     */
    private function irbiSummary(?array $index, int $year): array
    {
        if ($index === null) {
            return [
                'status' => 'unavailable',
                'year' => $year,
                'scope' => 'district_administrative_index',
                'multi_hazard' => ['score' => null, 'risk_class' => null],
                'hazards' => null,
                'source' => null,
                'source_url' => null,
            ];
        }

        $scores = $index['scores'] ?? [];
        $multiHazard = $scores['multi_bahaya'] ?? null;

        return [
            'status' => is_array($multiHazard) && is_numeric($multiHazard['score'] ?? null)
                ? 'available'
                : 'unavailable',
            'year' => $index['year'] ?? $year,
            'scope' => 'district_administrative_index',
            'multi_hazard' => [
                'score' => is_array($multiHazard) && is_numeric($multiHazard['score'] ?? null)
                    ? (float) $multiHazard['score']
                    : null,
                'risk_class' => $multiHazard['risk_class'] ?? null,
            ],
            'hazards' => is_array($scores) ? $scores : null,
            'source' => $index['source'] ?? null,
            'source_url' => $index['source_url'] ?? null,
            'reason' => is_array($multiHazard) && is_numeric($multiHazard['score'] ?? null)
                ? null
                : 'score_not_published',
        ];
    }
}
