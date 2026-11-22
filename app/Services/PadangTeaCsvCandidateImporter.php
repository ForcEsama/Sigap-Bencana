<?php

namespace App\Services;

use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PadangTeaCsvCandidateImporter
{
    public const SOURCE_SLUG = 'padang-tea-planning-csv';

    private const COORDINATE_METHOD = 'manual_visual_digitization_from_geographic_graticule';

    /**
     * @return array{
     *     draft_sha256: string,
     *     coordinates_sha256: string,
     *     combined_sha256: string,
     *     locations: int,
     *     planned_created: int,
     *     planned_revised: int,
     *     unchanged: int,
     *     conflicts: list<array{location_code: string, reason: string}>,
     *     duplicate_draft_codes: list<string>,
     *     duplicate_coordinate_codes: list<string>,
     *     orphan_coordinate_codes: list<string>,
     *     malformed_rows: list<array{file: string, row: int}>
     * }
     */
    public function preview(string $draftPath, string $coordinatesPath): array
    {
        $dataset = $this->readDataset($draftPath, $coordinatesPath);
        $result = [
            'draft_sha256' => $dataset['draft_sha256'],
            'coordinates_sha256' => $dataset['coordinates_sha256'],
            'combined_sha256' => $dataset['combined_sha256'],
            'locations' => count($dataset['locations']),
            'planned_created' => 0,
            'planned_revised' => 0,
            'unchanged' => 0,
            'conflicts' => $dataset['conflicts'],
            'duplicate_draft_codes' => $dataset['duplicate_draft_codes'],
            'duplicate_coordinate_codes' => $dataset['duplicate_coordinate_codes'],
            'orphan_coordinate_codes' => $dataset['orphan_coordinate_codes'],
            'malformed_rows' => $dataset['malformed_rows'],
        ];

        try {
            $source = ExternalDataSource::query()->where('slug', self::SOURCE_SLUG)->first();
            if ($source !== null && ($source->source_type !== 'csv' || $source->is_active)) {
                foreach ($dataset['locations'] as $location) {
                    $result['conflicts'][] = [
                        'location_code' => $location['location_code'],
                        'reason' => 'Konfigurasi sumber CSV Padang bukan sumber impor manual nonaktif.',
                    ];
                }

                return $result;
            }

            foreach ($dataset['locations'] as $location) {
                if ($source === null) {
                    $result['planned_created']++;

                    continue;
                }

                $recordKey = $this->recordKey($dataset['combined_sha256'], $location['location_code']);
                $existingImport = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $source->getKey())
                    ->where('record_key', $recordKey)
                    ->exists();

                if ($existingImport) {
                    $result['unchanged']++;

                    continue;
                }

                $history = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $source->getKey())
                    ->where('external_record_id', $location['location_code'])
                    ->orderBy('id')
                    ->get();
                $head = $this->revisionHead($history);

                if ($head['conflict'] !== null) {
                    $result['conflicts'][] = [
                        'location_code' => $location['location_code'],
                        'reason' => $head['conflict'],
                    ];

                    continue;
                }

                if ($head['record'] === null) {
                    $result['planned_created']++;
                } else {
                    $result['planned_revised']++;
                }
            }
        } catch (\Throwable $exception) {
            throw new RuntimeException('Pemeriksaan read-only database untuk preview gagal. Tidak ada data yang diubah.');
        }

        return $result;
    }

    /**
     * @return array{
     *     draft_sha256: string,
     *     coordinates_sha256: string,
     *     combined_sha256: string,
     *     created: int,
     *     revised: int,
     *     unchanged: int,
     *     conflicts: list<array{location_code: string, reason: string}>,
     *     duplicate_draft_codes: list<string>,
     *     duplicate_coordinate_codes: list<string>,
     *     orphan_coordinate_codes: list<string>,
     *     malformed_rows: list<array{file: string, row: int}>
     * }
     */
    public function import(string $draftPath, string $coordinatesPath): array
    {
        $dataset = $this->readDataset($draftPath, $coordinatesPath);

        return DB::transaction(function () use ($dataset, $draftPath, $coordinatesPath): array {
            $source = ExternalDataSource::query()->firstOrCreate(
                ['slug' => self::SOURCE_SLUG],
                [
                    'name' => 'Dokumen perencanaan TEA Kota Padang (CSV)',
                    'source_type' => 'csv',
                    'provider_name' => 'Dokumen perencanaan Kota Padang',
                    'base_url' => null,
                    'attribution' => 'Dokumen sumber tercatat per kandidat; ketentuan lisensi belum dinyatakan.',
                    'license_name' => null,
                    'owner_name' => null,
                    'is_active' => false,
                    'config' => [
                        'ingestion_mode' => 'manual_file_import',
                        'public_provider_sync' => false,
                    ],
                ],
            );

            if ($source->source_type !== 'csv' || $source->is_active) {
                throw new RuntimeException('Konfigurasi sumber CSV Padang berbeda dari mode impor manual nonaktif. Tidak ada kandidat yang diimpor.');
            }

            $source = ExternalDataSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $result = [
                'draft_sha256' => $dataset['draft_sha256'],
                'coordinates_sha256' => $dataset['coordinates_sha256'],
                'combined_sha256' => $dataset['combined_sha256'],
                'created' => 0,
                'revised' => 0,
                'unchanged' => 0,
                'conflicts' => $dataset['conflicts'],
                'duplicate_draft_codes' => $dataset['duplicate_draft_codes'],
                'duplicate_coordinate_codes' => $dataset['duplicate_coordinate_codes'],
                'orphan_coordinate_codes' => $dataset['orphan_coordinate_codes'],
                'malformed_rows' => $dataset['malformed_rows'],
            ];

            foreach ($dataset['locations'] as $location) {
                $recordKey = $this->recordKey($dataset['combined_sha256'], $location['location_code']);
                $existingImport = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $source->getKey())
                    ->where('record_key', $recordKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingImport !== null) {
                    $result['unchanged']++;

                    continue;
                }

                $history = ExternalEvacuationRecord::query()
                    ->where('external_data_source_id', $source->getKey())
                    ->where('external_record_id', $location['location_code'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $head = $this->revisionHead($history);

                if ($head['conflict'] !== null) {
                    $result['conflicts'][] = [
                        'location_code' => $location['location_code'],
                        'reason' => $head['conflict'],
                    ];

                    continue;
                }

                $version = $head['record'] === null ? 1 : (int) $head['record']->revision_number + 1;
                if ($version > 65535) {
                    $result['conflicts'][] = [
                        'location_code' => $location['location_code'],
                        'reason' => 'Batas nomor versi schema tercapai; perlu pemeriksaan admin.',
                    ];

                    continue;
                }

                $payload = $this->payload($location, $draftPath, $coordinatesPath, $dataset);
                $record = new ExternalEvacuationRecord([
                    'external_data_source_id' => $source->getKey(),
                    'external_record_id' => $location['location_code'],
                    'import_file_checksum' => $dataset['combined_sha256'],
                    'import_location_code' => $location['location_code'],
                    'record_key' => $recordKey,
                    'name' => $location['name'],
                    'address' => $location['address'] !== '' ? $location['address'] : null,
                    'description' => $location['description'] !== '' ? $location['description'] : null,
                    'latitude' => $location['coordinate']['latitude'],
                    'longitude' => $location['coordinate']['longitude'],
                    'normalized_payload' => $payload,
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                    'verification_status' => 'pending_review',
                ]);
                $record->forceFill([
                    'evacuation_post_id' => null,
                    'proposal_target_evacuation_post_id' => null,
                    'submitted_by' => null,
                    'revision_of_record_id' => $head['record']?->getKey(),
                    'revision_group_key' => $head['record']?->revision_group_key ?? (string) Str::uuid(),
                    'revision_number' => $version,
                ])->save();

                if ($head['record'] === null) {
                    $result['created']++;
                } else {
                    $result['revised']++;
                }
            }

            return $result;
        });
    }

    /**
     * @param  Collection<int, ExternalEvacuationRecord>  $history
     * @return array{record: ?ExternalEvacuationRecord, conflict: ?string}
     */
    private function revisionHead(Collection $history): array
    {
        if ($history->isEmpty()) {
            return ['record' => null, 'conflict' => null];
        }

        $parentIds = $history->pluck('revision_of_record_id')->filter()->map(fn ($id): int => (int) $id)->all();
        $heads = $history->reject(fn (ExternalEvacuationRecord $record): bool => in_array((int) $record->getKey(), $parentIds, true));

        if ($heads->count() !== 1) {
            return ['record' => null, 'conflict' => 'Rantai kandidat memiliki lebih dari satu head atau struktur yang tidak konsisten.'];
        }

        $head = $heads->first();
        if ($head->revision_group_key === null || $head->revision_number === null) {
            return ['record' => null, 'conflict' => 'Kandidat sebelumnya belum memiliki metadata versi; tidak dibuat perubahan otomatis.'];
        }

        foreach ($history as $record) {
            if ($record->revision_group_key !== $head->revision_group_key) {
                return ['record' => null, 'conflict' => 'Rantai kandidat memiliki kelompok revisi yang berbeda.'];
            }

            if ($record->evacuation_post_id !== null) {
                return ['record' => null, 'conflict' => 'Rantai kandidat sudah terhubung dengan lokasi operasional; impor revisi otomatis ditahan.'];
            }

            if ($record->proposal_target_evacuation_post_id !== null) {
                return ['record' => null, 'conflict' => 'Kandidat terhubung dengan proposal target; perlu pemeriksaan admin.'];
            }
        }

        return ['record' => $head, 'conflict' => null];
    }

    /**
     * @return array{
     *     draft_sha256: string,
     *     coordinates_sha256: string,
     *     combined_sha256: string,
     *     locations: list<array<string, mixed>>,
     *     duplicate_draft_codes: list<string>,
     *     duplicate_coordinate_codes: list<string>,
     *     orphan_coordinate_codes: list<string>,
     *     malformed_rows: list<array{file: string, row: int}>,
     *     conflicts: list<array{location_code: string, reason: string}>
     * }
     */
    private function readDataset(string $draftPath, string $coordinatesPath): array
    {
        $draftContents = $this->fileContents($draftPath);
        $coordinateContents = $this->fileContents($coordinatesPath);
        $draftSha256 = hash('sha256', $draftContents);
        $coordinatesSha256 = hash('sha256', $coordinateContents);
        $combinedSha256 = hash('sha256', "draft:{$draftSha256}\ncoordinates:{$coordinatesSha256}");
        $draft = $this->readCsv($draftContents, basename($draftPath), [
            'record_type', 'location_code', 'site_type', 'name', 'address', 'description',
            'capacity', 'source_document', 'source_page', 'verification_status', 'manual_review_note',
        ]);
        $coordinates = $this->readCsv($coordinateContents, basename($coordinatesPath), [
            'record_type', 'location_code', 'site_type', 'name', 'latitude', 'longitude',
            'coordinate_method', 'coordinate_error_m', 'coordinate_review_status',
            'source_document', 'source_page', 'verification_status', 'manual_review_note',
        ]);

        $draftGroups = $this->groupByLocationCode($draft['rows']);
        $coordinateGroups = $this->groupByLocationCode($coordinates['rows']);
        $duplicateDraftCodes = $this->duplicateCodes($draftGroups);
        $duplicateCoordinateCodes = $this->duplicateCodes($coordinateGroups);
        $draftCodes = array_fill_keys(array_keys($draftGroups), true);
        $orphanCoordinateCodes = array_values(array_diff(array_keys($coordinateGroups), array_keys($draftCodes)));
        $duplicateDraftLookup = array_fill_keys($duplicateDraftCodes, true);
        $duplicateCoordinateLookup = array_fill_keys($duplicateCoordinateCodes, true);
        $locations = [];
        $conflicts = [];

        foreach ($draftGroups as $code => $rows) {
            if (isset($duplicateDraftLookup[$code])) {
                continue;
            }

            $row = $rows[0];
            if (($row['record_type'] ?? '') !== 'planning_destination'
                || ($row['site_type'] ?? '') !== 'TEA'
                || ($row['verification_status'] ?? '') !== 'historical_planning_data_unverified'
                || trim((string) ($row['name'] ?? '')) === '') {
                $conflicts[] = ['location_code' => $code, 'reason' => 'Baris bukan lokasi perencanaan TEA yang belum terverifikasi.'];

                continue;
            }

            $coordinateRow = null;
            if (isset($duplicateCoordinateLookup[$code])) {
                $conflicts[] = ['location_code' => $code, 'reason' => 'location_code koordinat duplikat; koordinat ditahan untuk review.'];
            } elseif (isset($coordinateGroups[$code])) {
                $coordinateRow = $coordinateGroups[$code][0];
            }

            $coordinate = $this->coordinateCandidate($row, $coordinateRow, $code, $conflicts);
            $locations[] = [
                'location_code' => $code,
                'name' => trim((string) $row['name']),
                'address' => trim((string) ($row['address'] ?? '')),
                'description' => trim((string) ($row['description'] ?? '')),
                'planning_capacity' => trim((string) ($row['capacity'] ?? '')),
                'source_document' => trim((string) ($row['source_document'] ?? '')),
                'source_page' => trim((string) ($row['source_page'] ?? '')),
                'manual_review_note' => trim((string) ($row['manual_review_note'] ?? '')),
                'coordinate' => $coordinate,
                'coordinate_source' => $coordinateRow,
                'draft_source' => $row,
            ];
        }

        return [
            'draft_sha256' => $draftSha256,
            'coordinates_sha256' => $coordinatesSha256,
            'combined_sha256' => $combinedSha256,
            'locations' => $locations,
            'duplicate_draft_codes' => $duplicateDraftCodes,
            'duplicate_coordinate_codes' => $duplicateCoordinateCodes,
            'orphan_coordinate_codes' => $orphanCoordinateCodes,
            'malformed_rows' => [...$draft['malformed_rows'], ...$coordinates['malformed_rows']],
            'conflicts' => $conflicts,
        ];
    }

    /**
     * @param  array<string, string>|null  $coordinateRow
     * @param  list<array{location_code: string, reason: string}>  $conflicts
     * @return array{latitude: ?string, longitude: ?string, status: string, raw_latitude: ?string, raw_longitude: ?string, method: ?string, note: ?string}
     */
    private function coordinateCandidate(array $draftRow, ?array $coordinateRow, string $code, array &$conflicts): array
    {
        if ($coordinateRow === null) {
            return [
                'latitude' => null,
                'longitude' => null,
                'status' => 'not_available',
                'raw_latitude' => null,
                'raw_longitude' => null,
                'method' => self::COORDINATE_METHOD,
                'note' => 'Koordinat belum tersedia pada file preliminary.',
            ];
        }

        $identityMatches = ($coordinateRow['record_type'] ?? null) === ($draftRow['record_type'] ?? null)
            && ($coordinateRow['site_type'] ?? null) === ($draftRow['site_type'] ?? null)
            && trim((string) ($coordinateRow['name'] ?? '')) === trim((string) ($draftRow['name'] ?? ''))
            && trim((string) ($coordinateRow['address'] ?? '')) === trim((string) ($draftRow['address'] ?? ''))
            && trim((string) ($coordinateRow['source_document'] ?? '')) === trim((string) ($draftRow['source_document'] ?? ''))
            && trim((string) ($coordinateRow['source_page'] ?? '')) === trim((string) ($draftRow['source_page'] ?? ''));
        $rawLatitude = trim((string) ($coordinateRow['latitude'] ?? ''));
        $rawLongitude = trim((string) ($coordinateRow['longitude'] ?? ''));
        $base = [
            'latitude' => null,
            'longitude' => null,
            'raw_latitude' => $rawLatitude !== '' ? $rawLatitude : null,
            'raw_longitude' => $rawLongitude !== '' ? $rawLongitude : null,
            'method' => trim((string) ($coordinateRow['coordinate_method'] ?? '')) ?: null,
            'note' => trim((string) ($coordinateRow['manual_review_note'] ?? '')) ?: null,
        ];

        if (! $identityMatches || ($coordinateRow['verification_status'] ?? null) !== 'digitized_unverified'
            || ($coordinateRow['coordinate_review_status'] ?? null) !== 'needs_manual_review'
            || ($coordinateRow['coordinate_method'] ?? null) !== self::COORDINATE_METHOD) {
            $conflicts[] = ['location_code' => $code, 'reason' => 'Identitas atau penanda verifikasi pada CSV koordinat tidak konsisten; koordinat ditahan.'];

            return [...$base, 'status' => 'source_conflict'];
        }

        if ($rawLatitude === '' && $rawLongitude === '') {
            return [...$base, 'status' => 'not_available'];
        }

        if (! is_numeric($rawLatitude) || ! is_numeric($rawLongitude)) {
            $conflicts[] = ['location_code' => $code, 'reason' => 'Koordinat tidak lengkap atau formatnya tidak valid; nilai koordinat ditahan.'];

            return [...$base, 'status' => 'invalid'];
        }

        $latitude = (float) $rawLatitude;
        $longitude = (float) $rawLongitude;
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            $conflicts[] = ['location_code' => $code, 'reason' => 'Koordinat di luar rentang geografis; nilai koordinat ditahan.'];

            return [...$base, 'status' => 'invalid'];
        }

        return [
            ...$base,
            'latitude' => number_format($latitude, 7, '.', ''),
            'longitude' => number_format($longitude, 7, '.', ''),
            'status' => 'needs_manual_review',
        ];
    }

    /**
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $dataset
     * @return array<string, mixed>
     */
    private function payload(array $location, string $draftPath, string $coordinatesPath, array $dataset): array
    {
        $coordinate = $location['coordinate'];
        $draftSource = $location['draft_source'];
        $coordinateSource = $location['coordinate_source'];

        return [
            'record_type' => 'padang_tea_planning_candidate',
            'location_code' => $location['location_code'],
            'source_files' => [
                [
                    'file_name' => basename($draftPath),
                    'sha256' => $dataset['draft_sha256'],
                    'source_document' => $location['source_document'],
                    'source_pages' => $location['source_page'],
                ],
                [
                    'file_name' => basename($coordinatesPath),
                    'sha256' => $dataset['coordinates_sha256'],
                    'source_document' => trim((string) ($coordinateSource['source_document'] ?? '')),
                    'source_pages' => trim((string) ($coordinateSource['source_page'] ?? '')),
                ],
            ],
            'combined_files_sha256' => $dataset['combined_sha256'],
            'planning_recommendation' => [
                'capacity_value' => $location['planning_capacity'] !== '' ? $location['planning_capacity'] : null,
                'capacity_semantics' => 'planning_recommendation_not_operational_capacity',
            ],
            'coordinate_candidate' => [
                'latitude_raw' => $coordinate['raw_latitude'],
                'longitude_raw' => $coordinate['raw_longitude'],
                'method' => $coordinate['method'],
                'review_status' => $coordinate['status'],
                'accuracy_m' => trim((string) ($coordinateSource['coordinate_error_m'] ?? '')) ?: null,
                'coordinate_verification_status' => trim((string) ($coordinateSource['verification_status'] ?? 'not_provided')),
                'note' => $coordinate['note'],
                'source_file' => basename($coordinatesPath),
            ],
            'planning_document' => [
                'record_type' => trim((string) ($draftSource['record_type'] ?? '')),
                'site_type' => trim((string) ($draftSource['site_type'] ?? '')),
                'verification_status' => trim((string) ($draftSource['verification_status'] ?? '')),
                'manual_review_note' => $location['manual_review_note'],
                'evacuation_route' => trim((string) ($draftSource['evacuation_route'] ?? '')),
            ],
            'review_flags' => [
                'requires_manual_review' => true,
                'coordinate_review_required' => true,
                'planning_capacity_is_not_operational' => true,
            ],
        ];
    }

    private function recordKey(string $combinedChecksum, string $locationCode): string
    {
        return 'padang-tea:'.$combinedChecksum.':'.$locationCode;
    }

    private function fileContents(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException('CSV sumber tidak ditemukan atau tidak dapat dibaca: '.basename($path));
        }

        $contents = @file_get_contents($path);
        if (! is_string($contents)) {
            throw new RuntimeException('CSV sumber tidak dapat dibaca: '.basename($path));
        }

        return $contents;
    }

    /**
     * @param  list<string>  $requiredHeaders
     * @return array{rows: list<array<string, string>>, malformed_rows: list<array{file: string, row: int}>}
     */
    private function readCsv(string $contents, string $filename, array $requiredHeaders): array
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('CSV sumber tidak dapat dibuka: '.$filename);
        }

        try {
            fwrite($handle, $contents);
            rewind($handle);
            $headers = fgetcsv($handle);
            if ($headers === false) {
                throw new RuntimeException('CSV sumber kosong: '.$filename);
            }

            $headers = array_map(static fn ($header): string => trim((string) $header, " \t\n\r\0\x0B\xEF\xBB\xBF"), $headers);
            if (count(array_unique($headers)) !== count($headers) || array_diff($requiredHeaders, $headers) !== []) {
                throw new RuntimeException('Header CSV tidak sesuai kontrak impor: '.$filename);
            }

            $rows = [];
            $malformedRows = [];
            $rowNumber = 1;
            while (($values = fgetcsv($handle)) !== false) {
                $rowNumber++;
                if ($values === [null] || count($values) !== count($headers)) {
                    $malformedRows[] = ['file' => $filename, 'row' => $rowNumber];

                    continue;
                }

                $row = array_combine($headers, array_map(static fn ($value): string => trim((string) $value), $values));
                if (! is_array($row)) {
                    $malformedRows[] = ['file' => $filename, 'row' => $rowNumber];

                    continue;
                }

                $code = trim((string) ($row['location_code'] ?? ''));
                if ($code === '') {
                    $malformedRows[] = ['file' => $filename, 'row' => $rowNumber];

                    continue;
                }

                $row['_row_number'] = (string) $rowNumber;
                $rows[] = $row;
            }

            return ['rows' => $rows, 'malformed_rows' => $malformedRows];
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return array<string, list<array<string, string>>>
     */
    private function groupByLocationCode(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['location_code']][] = $row;
        }

        return $groups;
    }

    /**
     * @param  array<string, list<array<string, string>>>  $groups
     * @return list<string>
     */
    private function duplicateCodes(array $groups): array
    {
        $duplicates = [];
        foreach ($groups as $code => $rows) {
            if (count($rows) > 1) {
                $duplicates[] = $code;
            }
        }

        sort($duplicates);

        return $duplicates;
    }
}
