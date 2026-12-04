<?php

namespace App\Services\EvacuationSourceAdapters;

use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class BnpbArcGisDisplacementPostAdapter
{
    public const SERVICE_URL = 'https://gis.bnpb.go.id/server/rest/services/Hosted/pos_pengungsi/FeatureServer/0';

    private const MAX_OBJECT_IDS = 250000;

    /**
     * @param  array{west: float, south: float, east: float, north: float}|null  $boundingBox
     * @return Generator<int, array{observed_at: string, object_ids_total: int, object_id_field: string, provider_total_count: int, max_record_count: int|null, supports_pagination: bool|null, requested_batch_size: int, effective_batch_size: int, feature_query_count: int, query_request_count: int, bounding_box: array{west: float, south: float, east: float, north: float}|null, features: list<array<string, mixed>>}>
     */
    public function fetchBatches(int $batchSize = 200, ?array $boundingBox = null): Generator
    {
        if ($batchSize < 1 || $batchSize > 1000) {
            throw new RuntimeException('Ukuran batch harus berada pada rentang 1 sampai 1000.');
        }

        $metadata = $this->getJson(self::SERVICE_URL, ['f' => 'pjson']);
        $fieldMap = $this->validateLayerMetadata($metadata);
        $queryScope = $this->queryScope($boundingBox);
        $countResponse = $this->getJson(self::SERVICE_URL.'/query', array_merge($queryScope, [
            'where' => '1=1',
            'returnCountOnly' => 'true',
            'returnGeometry' => 'false',
            'f' => 'json',
        ]));
        $providerTotalCount = $countResponse['count'] ?? null;

        if (! is_int($providerTotalCount) || $providerTotalCount < 0) {
            throw new RuntimeException('Layanan BNPB tidak memberikan jumlah feature yang valid.');
        }

        $idResponse = $this->getJson(self::SERVICE_URL.'/query', array_merge($queryScope, [
            'where' => '1=1',
            'returnIdsOnly' => 'true',
            'returnGeometry' => 'false',
            'f' => 'json',
        ]));
        $this->assertArcGisResponse($idResponse);
        $objectIds = $idResponse['objectIds'] ?? [];

        if (! is_array($objectIds)) {
            throw new RuntimeException('Respons BNPB tidak berisi daftar object ID yang valid.');
        }

        if (count($objectIds) > self::MAX_OBJECT_IDS) {
            throw new RuntimeException('Jumlah object ID melewati batas aman satu sinkronisasi; gunakan query wilayah bertahap.');
        }

        $validObjectIds = array_values(array_filter($objectIds, fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id))));

        if (count($validObjectIds) !== count($objectIds) || count(array_unique(array_map('strval', $validObjectIds))) !== count($validObjectIds)) {
            throw new RuntimeException('Daftar object ID BNPB mengandung nilai tidak valid atau duplikat.');
        }

        $objectIds = $validObjectIds;

        if (count($objectIds) !== $providerTotalCount) {
            throw new RuntimeException('Jumlah ID dan jumlah feature BNPB berbeda; sinkronisasi dihentikan agar cakupan parsial tidak dianggap lengkap.');
        }

        $observedAt = now()->toIso8601String();
        $maxRecordCount = isset($metadata['maxRecordCount']) && is_numeric($metadata['maxRecordCount']) ? (int) $metadata['maxRecordCount'] : null;
        $supportsPagination = data_get($metadata, 'advancedQueryCapabilities.supportsPagination');
        $supportsPagination = is_bool($supportsPagination) ? $supportsPagination : null;
        $effectiveBatchSize = $maxRecordCount !== null && $maxRecordCount > 0
            ? min($batchSize, $maxRecordCount)
            : $batchSize;
        $featureQueryCount = (int) ceil(count($objectIds) / $effectiveBatchSize);

        if ($objectIds === []) {
            yield [
                'observed_at' => $observedAt,
                'object_ids_total' => 0,
                'object_id_field' => $fieldMap['id'],
                'provider_total_count' => 0,
                'max_record_count' => $maxRecordCount,
                'supports_pagination' => $supportsPagination,
                'requested_batch_size' => $batchSize,
                'effective_batch_size' => $effectiveBatchSize,
                'feature_query_count' => 0,
                'query_request_count' => 3,
                'bounding_box' => $boundingBox,
                'features' => [],
            ];

            return;
        }

        foreach (array_chunk($objectIds, $effectiveBatchSize) as $ids) {
            $response = $this->getJson(self::SERVICE_URL.'/query', array_merge($queryScope, [
                'objectIds' => implode(',', $ids),
                'outFields' => implode(',', array_values(array_unique($fieldMap))),
                'returnGeometry' => 'false',
                'f' => 'json',
            ]));
            $this->assertArcGisResponse($response);

            if (filter_var($response['exceededTransferLimit'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                throw new RuntimeException('Batch feature BNPB melewati batas transfer; sinkronisasi dihentikan agar data tidak parsial.');
            }

            $features = $response['features'] ?? null;

            if (! is_array($features) || count($features) !== count($ids)) {
                throw new RuntimeException('Batch feature BNPB tidak lengkap; sinkronisasi dihentikan agar data parsial tidak dianggap lengkap.');
            }

            $normalizedFeatures = array_map(fn (array $feature): array => $this->normalizeFeature($feature, $fieldMap, $observedAt), $features);
            $requestedIds = array_map('strval', $ids);
            $receivedIds = array_map(fn (array $feature): string => $feature['external_record_id'], $normalizedFeatures);
            sort($requestedIds);
            sort($receivedIds);

            if ($receivedIds !== $requestedIds) {
                throw new RuntimeException('Batch BNPB mengembalikan object ID yang tidak sesuai dengan permintaan.');
            }

            yield [
                'observed_at' => $observedAt,
                'object_ids_total' => count($objectIds),
                'object_id_field' => $fieldMap['id'],
                'provider_total_count' => $providerTotalCount,
                'max_record_count' => $maxRecordCount,
                'supports_pagination' => $supportsPagination,
                'requested_batch_size' => $batchSize,
                'effective_batch_size' => $effectiveBatchSize,
                'feature_query_count' => $featureQueryCount,
                'query_request_count' => 3 + $featureQueryCount,
                'bounding_box' => $boundingBox,
                'features' => $normalizedFeatures,
            ];
        }
    }

    /** @param array{west: float, south: float, east: float, north: float}|null $boundingBox
     * @return array<string, string>
     */
    private function queryScope(?array $boundingBox): array
    {
        if ($boundingBox === null) {
            return [];
        }

        return [
            'geometry' => json_encode([
                'xmin' => $boundingBox['west'],
                'ymin' => $boundingBox['south'],
                'xmax' => $boundingBox['east'],
                'ymax' => $boundingBox['north'],
                'spatialReference' => ['wkid' => 4326],
            ], JSON_THROW_ON_ERROR),
            'geometryType' => 'esriGeometryEnvelope',
            'inSR' => '4326',
            'spatialRel' => 'esriSpatialRelIntersects',
        ];
    }

    /** @return array<string, string> */
    private function validateLayerMetadata(array $metadata): array
    {
        if (($metadata['type'] ?? null) !== 'Feature Layer' || ($metadata['geometryType'] ?? null) !== 'esriGeometryPoint') {
            throw new RuntimeException('Layer BNPB berubah tipe; adapter hanya menerima feature layer titik.');
        }

        $fields = collect($metadata['fields'] ?? [])
            ->filter(fn (mixed $field): bool => is_array($field) && isset($field['name']))
            ->keyBy(fn (array $field): string => Str::lower($field['name']))->all();
        $objectIdField = Str::lower((string) ($metadata['objectIdField'] ?? ''));
        $required = ['fid', 'pos_pengun', 'latitude', 'longitude'];

        foreach ($required as $field) {
            if (! isset($fields[$field])) {
                throw new RuntimeException('Skema layer BNPB berubah; field wajib '.$field.' tidak ditemukan.');
            }
        }

        if ($objectIdField !== 'fid' || ($fields['fid']['type'] ?? null) !== 'esriFieldTypeOID') {
            throw new RuntimeException('Field object ID layer BNPB tidak lagi cocok dengan identitas fid yang dipetakan.');
        }

        $map = [
            'id' => $fields['fid']['name'],
            'name' => $fields['pos_pengun']['name'],
            'latitude' => $fields['latitude']['name'],
            'longitude' => $fields['longitude']['name'],
        ];

        if (isset($fields['tipe_pos_p'])) {
            $map['type'] = $fields['tipe_pos_p']['name'];
        }

        return $map;
    }

    /** @param array<string, string> $fieldMap
     * @return array<string, mixed>
     */
    private function normalizeFeature(array $feature, array $fieldMap, string $observedAt): array
    {
        $attributes = $feature['attributes'] ?? null;

        if (! is_array($attributes)) {
            throw new RuntimeException('Feature BNPB tidak memiliki atribut yang valid.');
        }

        $externalId = $attributes[$fieldMap['id']] ?? null;
        if (! (is_int($externalId) || (is_string($externalId) && ctype_digit($externalId)))) {
            throw new RuntimeException('Feature BNPB tidak memiliki fid yang valid.');
        }

        $nameValue = $attributes[$fieldMap['name']] ?? null;
        $name = is_string($nameValue) ? trim($nameValue) : '';
        $validName = $name !== '' && mb_strlen($name) <= 255;
        $rawLatitude = $attributes[$fieldMap['latitude']] ?? null;
        $rawLongitude = $attributes[$fieldMap['longitude']] ?? null;
        $coordinateStatus = $this->coordinateStatus($rawLatitude, $rawLongitude);

        $payload = [
            'record_type' => 'bnpb_displacement_post_candidate',
            'provider' => 'BNPB',
            'layer_url' => self::SERVICE_URL,
            'layer_object_id' => (string) $externalId,
            'retrieved_at' => $observedAt,
            'source_attributes' => [
                'name' => $nameValue,
                'type' => isset($fieldMap['type']) ? ($attributes[$fieldMap['type']] ?? null) : null,
                'latitude' => $rawLatitude,
                'longitude' => $rawLongitude,
            ],
            'coordinate_status' => $coordinateStatus,
        ];
        $contentJson = json_encode([
            'external_record_id' => (string) $externalId,
            'source_attributes' => $payload['source_attributes'],
            'coordinate_status' => $coordinateStatus,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return [
            'external_record_id' => (string) $externalId,
            'record_key' => hash('sha256', self::SERVICE_URL.'|fid|'.$externalId),
            'name' => $validName ? $name : null,
            'is_valid_name' => $validName,
            'latitude' => $coordinateStatus === 'available' ? round((float) $rawLatitude, 7) : null,
            'longitude' => $coordinateStatus === 'available' ? round((float) $rawLongitude, 7) : null,
            'source_observed_at' => $observedAt,
            'normalized_payload' => $payload,
            'content_sha256' => hash('sha256', $contentJson),
        ];
    }

    private function coordinateStatus(mixed $latitude, mixed $longitude): string
    {
        if ($latitude === null && $longitude === null) {
            return 'not_available';
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return 'invalid';
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        return $latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180
            ? 'available'
            : 'invalid';
    }

    /** @return array<string, mixed> */
    private function getJson(string $url, array $query): array
    {
        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(30)
                ->get($url, $query)
                ->throw();
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Koneksi ke layanan BNPB gagal.', previous: $exception);
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Layanan BNPB tidak mengembalikan JSON yang valid.');
        }

        $this->assertArcGisResponse($json);

        return $json;
    }

    /** @param array<string, mixed> $payload */
    private function assertArcGisResponse(array $payload): void
    {
        if (isset($payload['error'])) {
            $code = is_array($payload['error']) ? ($payload['error']['code'] ?? 'unknown') : 'unknown';
            throw new RuntimeException('Layanan ArcGIS BNPB mengembalikan error '.$code.'.');
        }
    }
}
