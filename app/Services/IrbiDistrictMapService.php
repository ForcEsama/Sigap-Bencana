<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;
use Throwable;

class IrbiDistrictMapService
{
    private const int CACHE_TTL_SECONDS = 21600;

    public function __construct(private readonly ExternalFeedCache $cache) {}

    /** @return array<string, mixed> */
    public function featureCollection(int $year = 2025): array
    {
        $snapshot = $this->localSnapshot();
        if ($snapshot !== null) {
            return $year === 2025 ? $snapshot : $this->historicalFeatureCollection($snapshot, $year);
        }

        if ($year !== 2025) {
            throw new RuntimeException('Snapshot batas wilayah IRBI tidak tersedia untuk tahun yang dipilih.');
        }

        return $this->cache->remember(
            'irbi-2025-district-map-v3',
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->loadFeatureCollection(),
        );
    }

    /** @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    private function historicalFeatureCollection(array $snapshot, int $year): array
    {
        $yearConfigurations = config('risk_map.irbi_years', []);
        $yearConfiguration = $yearConfigurations[$year] ?? null;

        if (! is_array($yearConfiguration)) {
            throw new RuntimeException('Data IRBI untuk tahun yang dipilih belum tersedia.');
        }

        $path = resource_path($yearConfiguration['rankings_file']);
        if (! is_file($path)) {
            throw new RuntimeException('Snapshot peringkat IRBI untuk tahun yang dipilih tidak ditemukan.');
        }

        try {
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('Snapshot peringkat IRBI tidak dapat dibaca.');
            }

            $rankings = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException|RuntimeException $exception) {
            Log::error('The historical IRBI rankings could not be loaded.', [
                'year' => $year,
                'path' => $path,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Snapshot peringkat IRBI untuk tahun yang dipilih tidak valid.', previous: $exception);
        }

        if (! is_array($rankings)
            || (int) ($rankings['year'] ?? 0) !== $year
            || ! is_array($rankings['multi_hazard'] ?? null)
            || count($rankings['multi_hazard']) !== (int) $yearConfiguration['record_count']) {
            throw new RuntimeException('Snapshot peringkat IRBI untuk tahun yang dipilih memiliki struktur tidak valid.');
        }

        $scoresByDistrict = [];
        foreach ($rankings['multi_hazard'] as $districtName => $record) {
            if (! is_string($districtName) || ! is_array($record)) {
                continue;
            }

            $scoresByDistrict[$this->normalizeDistrictName($districtName)] = $record;
        }

        $matchedDistricts = [];
        foreach ($snapshot['features'] as &$feature) {
            $feature['properties'] = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            unset($feature['properties']['irbi_2025']);
            $districtName = (string) ($feature['properties']['district_name'] ?? '');
            $districtKey = $this->normalizeDistrictName($districtName);
            $record = $scoresByDistrict[$districtKey] ?? null;

            if ($record === null) {
                $feature['properties']['irbi_'.$year] = null;

                continue;
            }

            $matchedDistricts[$districtKey] = true;
            $feature['properties']['irbi_'.$year] = [
                'year' => $year,
                'source' => $yearConfiguration['source'],
                'source_url' => $yearConfiguration['source_url'],
                'scores' => [
                    'multi_bahaya' => [
                        'label' => 'Multi-Bahaya',
                        'score' => is_numeric($record['score'] ?? null) ? (float) $record['score'] : null,
                        'risk_class' => in_array($record['risk_class'] ?? null, ['rendah', 'sedang', 'tinggi'], true)
                            ? $record['risk_class']
                            : null,
                    ],
                ],
            ];
        }
        unset($feature);

        if (count($matchedDistricts) !== (int) $yearConfiguration['record_count']) {
            throw new RuntimeException('Sebagian skor IRBI belum dapat dipasangkan dengan batas kabupaten/kota.');
        }

        $snapshot['meta'] = array_merge($snapshot['meta'], [
            'year' => $year,
            'source' => $yearConfiguration['source'],
            'source_url' => $yearConfiguration['source_url'],
            'score_source_url' => $yearConfiguration['source_url'],
            'score_records' => count($matchedDistricts),
            'matched_records' => count($matchedDistricts),
            'boundaries_without_score' => 0,
            'scores_without_boundary' => 0,
            'unmatched_score_codes' => [],
            'disaster_types' => [['key' => 'multi_bahaya', 'label' => 'Multi-Bahaya']],
            'unavailable_disaster_types' => [],
            'hazard_coverage' => ['multi_bahaya' => count($matchedDistricts)],
            'interpretation' => 'IRBI adalah indeks multi-bahaya tingkat kabupaten/kota menurut publikasi tahun '.$year.', bukan nilai risiko pada setiap koordinat GPS. Data per ancaman terperinci hanya tersedia pada tahun publikasi yang mencantumkannya.',
        ]);

        return $snapshot;
    }

    /** @return array<string, mixed>|null */
    private function localSnapshot(): ?array
    {
        $snapshotFile = config('risk_map.irbi_2025.snapshot_file', 'data/irbi/irbi_2025_districts.geojson');
        $path = resource_path($snapshotFile);

        if (! is_file($path)) {
            return null;
        }

        try {
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('The local IRBI snapshot file could not be read.');
            }

            $snapshot = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException|RuntimeException $exception) {
            Log::error('The local IRBI district snapshot could not be loaded.', [
                'path' => $path,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! is_array($snapshot)
            || ($snapshot['type'] ?? null) !== 'FeatureCollection'
            || ! is_array($snapshot['features'] ?? null)
            || ! is_array($snapshot['meta'] ?? null)) {
            Log::error('The local IRBI district snapshot has an invalid structure.', ['path' => $path]);

            return null;
        }

        return $snapshot;
    }

    /** @return array<string, mixed> */
    private function loadFeatureCollection(): array
    {
        $configuration = config('risk_map.irbi_2025');
        $rankings = $this->localRankings($configuration);

        $boundaryFeed = $this->cache->remember(
            'irbi-2025-district-boundaries-v1',
            86400,
            function () use ($configuration): array {
                $response = $this->externalRequest()->get($configuration['district_boundaries_url']);

                if (! $response->successful()) {
                    throw new RuntimeException('InaRISK district boundaries returned HTTP '.$response->status());
                }

                $boundaries = $response->json();
                if (! is_array($boundaries)
                    || ($boundaries['type'] ?? null) !== 'FeatureCollection'
                    || ! is_array($boundaries['features'] ?? null)) {
                    throw new RuntimeException('InaRISK returned an invalid district boundary collection.');
                }

                return ['status' => 'available', 'data' => $boundaries];
            },
        );

        $boundaries = $boundaryFeed['data'] ?? null;
        if (! is_array($boundaries)
            || ($boundaries['type'] ?? null) !== 'FeatureCollection'
            || ! is_array($boundaries['features'] ?? null)) {
            throw new RuntimeException('InaRISK district boundaries are not available and no cached copy exists.');
        }

        $supplementalBoundaryFeed = $this->cache->remember(
            'irbi-2025-supplemental-district-boundaries-v1',
            86400,
            function () use ($configuration): array {
                $response = $this->externalRequest()->get($configuration['supplemental_boundary_query_url'], [
                    'where' => $configuration['supplemental_boundary_where'],
                    'outFields' => 'OBJECTID,KDPKAB,WADMKK,WADMPR',
                    'returnGeometry' => 'true',
                    'outSR' => '4326',
                    'f' => 'geojson',
                ]);

                if (! $response->successful()) {
                    throw new RuntimeException('InaRISK supplemental district boundaries returned HTTP '.$response->status());
                }

                $collection = $response->json();
                if (! is_array($collection)
                    || ($collection['type'] ?? null) !== 'FeatureCollection'
                    || ! is_array($collection['features'] ?? null)) {
                    throw new RuntimeException('InaRISK returned invalid supplemental district boundaries.');
                }

                return ['status' => 'available', 'features' => $collection['features']];
            },
        );

        $existingDistrictNames = [];
        foreach ($boundaries['features'] as $boundaryFeature) {
            $boundaryName = $boundaryFeature['properties']['name'] ?? null;
            if (is_string($boundaryName) && trim($boundaryName) !== '') {
                $existingDistrictNames[$this->normalizeDistrictName($boundaryName)] = true;
            }
        }

        $supplementalFeatures = [];
        foreach ($supplementalBoundaryFeed['features'] ?? [] as $supplementalFeature) {
            if (! is_array($supplementalFeature)
                || ! is_array($supplementalFeature['properties'] ?? null)
                || ! is_array($supplementalFeature['geometry'] ?? null)) {
                continue;
            }

            $supplementalProperties = $supplementalFeature['properties'];
            $supplementalName = trim((string) ($supplementalProperties['WADMKK'] ?? ''));
            $supplementalKey = $this->normalizeDistrictName($supplementalName);

            if ($supplementalName === '' || isset($existingDistrictNames[$supplementalKey])) {
                continue;
            }

            $districtCode = preg_replace('/\D+/', '', (string) ($supplementalProperties['KDPKAB'] ?? ''));
            if (! is_string($districtCode) || $districtCode === '') {
                continue;
            }

            $supplementalFeatures[] = [
                'type' => 'Feature',
                'geometry' => $supplementalFeature['geometry'],
                'properties' => [
                    'ID_W' => $districtCode,
                    'name' => $supplementalName,
                    'PROVINSI' => trim((string) ($supplementalProperties['WADMPR'] ?? '')),
                ],
            ];
            $existingDistrictNames[$supplementalKey] = true;
        }

        $boundaries['features'] = [...$boundaries['features'], ...$supplementalFeatures];

        $features = [];
        $matchedDistricts = [];
        $boundaryCodes = [];
        $boundarySourceRecordCount = count($boundaries['features']);
        $skippedBoundaryRecordCount = 0;

        foreach ($boundaries['features'] as $feature) {
            if (! is_array($feature)
                || ! is_array($feature['properties'] ?? null)
                || ! is_array($feature['geometry'] ?? null)) {
                $skippedBoundaryRecordCount++;

                continue;
            }

            $properties = $feature['properties'];
            $districtCode = $this->districtCode($properties['ID_W'] ?? null);
            $districtName = trim((string) ($properties['name'] ?? ''));
            $districtKey = $this->normalizeDistrictName($districtName);
            $district = $rankings['districts'][$districtKey] ?? null;

            if ($districtCode === null || $districtName === '' || ! is_array($feature['geometry']['coordinates'] ?? null)) {
                $skippedBoundaryRecordCount++;

                continue;
            }

            if (isset($boundaryCodes[$districtCode])) {
                $skippedBoundaryRecordCount++;

                continue;
            }

            $boundaryCodes[$districtCode] = true;

            if ($district !== null) {
                $matchedDistricts[$district['district_name']] = true;
            }

            $features[] = [
                'type' => 'Feature',
                'geometry' => $this->geometryToWgs84($feature['geometry']),
                'properties' => [
                    'district_code' => $districtCode,
                    'district_name' => $district['district_name'] ?? $districtName,
                    'province_name' => $district['province_name'] ?? trim((string) ($properties['PROVINSI'] ?? '')),
                    'irbi_2025' => $district === null ? null : $this->publishedScores($district, $rankings['hazards']),
                ],
            ];
        }

        if (count($features) < 500) {
            throw new RuntimeException('InaRISK district boundaries are incomplete.');
        }

        $districtsWithoutBoundary = array_values(array_diff(
            array_column($rankings['districts'], 'district_name'),
            array_keys($matchedDistricts),
        ));
        $boundariesWithoutScoreCount = count(array_filter(
            $features,
            static fn (array $feature): bool => ! is_array($feature['properties']['irbi_2025'] ?? null),
        ));

        return [
            'status' => $districtsWithoutBoundary === [] && $boundariesWithoutScoreCount === 0
                ? 'available'
                : 'partial',
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'year' => 2025,
                'source' => 'InaRISK / BNPB - Buku IRBI 2025',
                'source_url' => $rankings['source_url'],
                'score_source_url' => $rankings['source_url'],
                'boundary_source_url' => $configuration['district_boundaries_url'],
                'score_records' => count($rankings['districts']),
                'boundary_source_records' => $boundarySourceRecordCount,
                'boundary_records' => count($features),
                'boundary_records_skipped' => $skippedBoundaryRecordCount,
                'supplemental_boundary_records' => count($supplementalFeatures),
                'boundary_source_crs' => 'EPSG:3857 for the snapshot and EPSG:4326 for supplemental BNPB polygons',
                'boundary_display_crs' => 'EPSG:4326',
                'matched_records' => count($matchedDistricts),
                'boundaries_without_score' => $boundariesWithoutScoreCount,
                'scores_without_boundary' => count($districtsWithoutBoundary),
                'unmatched_score_codes' => $districtsWithoutBoundary,
                'boundary_source_status' => $boundaryFeed['status'] ?? 'cached',
                'supplemental_boundary_source_status' => $supplementalBoundaryFeed['status'] ?? 'unavailable',
                'score_source_status' => 'snapshot',
                'disaster_types' => $this->disasterTypes($rankings['hazards']),
                'unavailable_disaster_types' => [],
                'hazard_coverage' => $rankings['hazard_coverage'],
                'fetched_at' => now()->toIso8601String(),
                'interpretation' => 'IRBI dan indeks risiko per ancaman adalah nilai administratif kabupaten/kota menurut publikasi IRBI 2025, bukan nilai risiko pada setiap koordinat GPS. Nilai ancaman yang tidak tercantum di tabel BNPB dibiarkan kosong; peta spasial InaRISK tetap visualisasi terpisah.',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function localRankings(array $configuration): array
    {
        $path = resource_path($configuration['rankings_file']);

        if (! is_file($path)) {
            throw new RuntimeException('The official IRBI 2025 ranking snapshot is missing.');
        }

        try {
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('The official IRBI 2025 ranking snapshot could not be read.');
            }

            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException|RuntimeException $exception) {
            Log::error('The official IRBI 2025 rankings could not be loaded.', [
                'path' => $path,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('The official IRBI 2025 ranking snapshot is invalid.', previous: $exception);
        }

        if (! is_array($data)
            || (int) ($data['year'] ?? 0) !== 2025
            || ! is_array($data['multi_hazard'] ?? null)
            || count($data['multi_hazard']) !== (int) $configuration['expected_district_score_count']
            || ! is_array($data['hazards'] ?? null)) {
            throw new RuntimeException('The official IRBI 2025 ranking snapshot has an invalid structure.');
        }

        $districts = [];
        foreach ($data['multi_hazard'] as $districtName => $aggregate) {
            if (! is_string($districtName) || ! is_array($aggregate)) {
                continue;
            }

            $districts[$this->normalizeDistrictName($districtName)] = [
                'district_name' => $districtName,
                'province_name' => trim((string) ($aggregate['province_name'] ?? '')),
                'multi_hazard' => $aggregate,
                'hazards' => [],
            ];
        }

        foreach ($data['hazards'] as $key => $hazard) {
            if (! is_string($key) || ! is_array($hazard) || ! is_array($hazard['records'] ?? null)) {
                continue;
            }

            foreach ($hazard['records'] as $districtName => $record) {
                if (! is_array($record)) {
                    continue;
                }

                $districtKey = $this->normalizeDistrictName((string) $districtName);
                if (isset($districts[$districtKey])) {
                    $districts[$districtKey]['hazards'][$key] = $record;
                }
            }
        }

        $hazardCoverage = ['multi_bahaya' => count($districts)];
        foreach ($data['hazards'] as $key => $hazard) {
            if (is_string($key) && is_array($hazard)) {
                $hazardCoverage[$key] = count($hazard['records'] ?? []);
            }
        }

        return [
            'source_url' => $data['source_url'] ?? config('risk_map.irbi_2025.source_url'),
            'districts' => $districts,
            'hazards' => $data['hazards'],
            'hazard_coverage' => $hazardCoverage,
        ];
    }

    /** @return array<string, mixed> */
    private function publishedScores(array $district, array $hazards): array
    {
        $aggregate = $district['multi_hazard'];
        $scores = [
            'multi_bahaya' => $this->scoreValue($aggregate, 'Multi-Bahaya'),
        ];

        foreach ($hazards as $key => $hazard) {
            $scores[$key] = $this->scoreValue(
                $district['hazards'][$key] ?? null,
                (string) ($hazard['label'] ?? $key),
            );
        }

        return [
            'year' => 2025,
            'source' => 'InaRISK / BNPB - Buku IRBI 2025',
            'source_url' => config('risk_map.irbi_2025.source_url'),
            'scores' => $scores,
        ];
    }

    /** @return array{label: string, score: float|null, risk_class: string|null} */
    private function scoreValue(?array $record, string $label): array
    {
        $score = $record['score'] ?? null;
        $riskClass = $record['risk_class'] ?? null;

        return [
            'label' => $label,
            'score' => is_numeric($score) ? (float) $score : null,
            'risk_class' => in_array($riskClass, ['rendah', 'sedang', 'tinggi'], true) ? $riskClass : null,
        ];
    }

    /** @return array<int, array{key: string, label: string}> */
    private function disasterTypes(array $hazards): array
    {
        $types = [['key' => 'multi_bahaya', 'label' => 'Multi-Bahaya']];

        foreach ($hazards as $key => $hazard) {
            if (is_string($key) && is_array($hazard) && is_string($hazard['label'] ?? null)) {
                $types[] = ['key' => $key, 'label' => $hazard['label']];
            }
        }

        return $types;
    }

    private function normalizeDistrictName(string $name): string
    {
        $name = mb_strtoupper(trim($name), 'UTF-8');
        $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? $name;
        $name = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);

        return match ($name) {
            'PAHUWATO' => 'POHUWATO',
            'KOTA PADANG SIDIMPUAN' => 'KOTA PADANGSIDIMPUAN',
            default => $name,
        };
    }

    /** @param array<string, mixed> $geometry
     * @return array<string, mixed>
     */
    private function geometryToWgs84(array $geometry): array
    {
        if (is_array($geometry['coordinates'] ?? null)) {
            $geometry['coordinates'] = $this->coordinatesToWgs84($geometry['coordinates']);
        }

        return $geometry;
    }

    /** @param array<int, mixed> $coordinates
     * @return array<int, mixed>
     */
    private function coordinatesToWgs84(array $coordinates): array
    {
        if (isset($coordinates[0], $coordinates[1]) && is_numeric($coordinates[0]) && is_numeric($coordinates[1])) {
            $x = (float) $coordinates[0];
            $y = (float) $coordinates[1];

            if (abs($x) <= 180 && abs($y) <= 90) {
                return $coordinates;
            }

            $radius = 6378137.0;
            $longitude = rad2deg($x / $radius);
            $latitude = rad2deg(2 * atan(exp($y / $radius)) - M_PI_2);

            return [$longitude, $latitude, ...array_slice($coordinates, 2)];
        }

        return array_map(
            fn (mixed $coordinate): mixed => is_array($coordinate)
                ? $this->coordinatesToWgs84($coordinate)
                : $coordinate,
            $coordinates,
        );
    }

    private function externalRequest(): PendingRequest
    {
        return Http::connectTimeout(15)
            ->timeout(120)
            ->retry([1000, 3000], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException);
    }

    private function districtCode(mixed $code): ?string
    {
        if (! is_string($code) && ! is_int($code)) {
            return null;
        }

        $code = trim((string) $code);

        return preg_match('/^\d{4,6}$/', $code) === 1 ? $code : null;
    }
}
