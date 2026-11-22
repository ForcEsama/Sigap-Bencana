<?php

namespace App\Services\EvacuationSourceAdapters;

use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class BnpbSumatraEvacuationPointsAdapter
{
    public const SERVICE_URL = 'https://gis.bnpb.go.id/server/rest/services/Hosted/titik_pengungsian_sumatera/FeatureServer/15';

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

        $metadata = $this->getJson(self::SERVICE_URL, ['f' => 'json']);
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
            throw new RuntimeException('Layanan BNPB Sumatera tidak memberikan jumlah feature yang valid.');
        }

        $idResponse = $this->getJson(self::SERVICE_URL.'/query', array_merge($queryScope, [
            'where' => '1=1',
            'returnIdsOnly' => 'true',
            'returnGeometry' => 'false',
            'f' => 'json',
        ]));
        $objectIds = $idResponse['objectIds'] ?? null;

        if (! is_array($objectIds) || count($objectIds) > self::MAX_OBJECT_IDS) {
            throw new RuntimeException('Daftar object ID BNPB Sumatera tidak valid atau melewati batas aman satu sinkronisasi.');
        }

        $validObjectIds = array_values(array_filter($objectIds, fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id))));
        if (count($validObjectIds) !== count($objectIds)
            || count(array_unique(array_map('strval', $validObjectIds))) !== count($validObjectIds)) {
            throw new RuntimeException('Daftar object ID BNPB Sumatera mengandung nilai tidak valid atau duplikat.');
        }

        if (count($validObjectIds) !== $providerTotalCount) {
            throw new RuntimeException('Jumlah ID dan jumlah feature BNPB Sumatera berbeda; pengambilan dihentikan agar data parsial tidak dianggap lengkap.');
        }

        $maxRecordCount = isset($metadata['maxRecordCount']) && is_numeric($metadata['maxRecordCount']) ? (int) $metadata['maxRecordCount'] : null;
        $effectiveBatchSize = $maxRecordCount !== null && $maxRecordCount > 0 ? min($batchSize, $maxRecordCount) : $batchSize;
        $featureQueryCount = (int) ceil(count($validObjectIds) / $effectiveBatchSize);
        $supportsPagination = data_get($metadata, 'advancedQueryCapabilities.supportsPagination');
        $supportsPagination = is_bool($supportsPagination) ? $supportsPagination : null;
        $observedAt = now()->toIso8601String();

        if ($validObjectIds === []) {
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

        foreach (array_chunk($validObjectIds, $effectiveBatchSize) as $ids) {
            $response = $this->getJson(self::SERVICE_URL.'/query', array_merge($queryScope, [
                'objectIds' => implode(',', $ids),
                'outFields' => implode(',', array_values(array_unique($fieldMap))),
                'returnGeometry' => 'false',
                'f' => 'json',
            ]));

            if (filter_var($response['exceededTransferLimit'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                throw new RuntimeException('Batch BNPB Sumatera melewati batas transfer; pengambilan dihentikan agar data tidak parsial.');
            }

            $features = $response['features'] ?? null;
            if (! is_array($features) || count($features) !== count($ids)) {
                throw new RuntimeException('Batch fitur BNPB Sumatera tidak lengkap; pengambilan dihentikan.');
            }

            $normalizedFeatures = array_map(fn (array $feature): array => $this->normalizeFeature($feature, $fieldMap, $observedAt), $features);
            $requestedIds = array_map('strval', $ids);
            $receivedIds = array_map(fn (array $feature): string => $feature['external_record_id'], $normalizedFeatures);
            sort($requestedIds);
            sort($receivedIds);

            if ($receivedIds !== $requestedIds) {
                throw new RuntimeException('BNPB Sumatera mengembalikan object ID yang tidak sesuai dengan permintaan.');
            }

            yield [
                'observed_at' => $observedAt,
                'object_ids_total' => count($validObjectIds),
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

    /** @return array<string, string> */
    private function validateLayerMetadata(array $metadata): array
    {
        if (($metadata['type'] ?? null) !== 'Feature Layer' || ($metadata['geometryType'] ?? null) !== 'esriGeometryPoint') {
            throw new RuntimeException('Layer titik BNPB Sumatera berubah tipe; adapter hanya menerima point feature layer.');
        }

        $fields = collect($metadata['fields'] ?? [])
            ->filter(fn (mixed $field): bool => is_array($field) && isset($field['name']))
            ->keyBy(fn (array $field): string => Str::lower($field['name']))->all();
        $objectIdField = Str::lower((string) ($metadata['objectIdField'] ?? ''));
        $required = ['objectid', 'titik_pengungsian', 'kecamatan', 'kabupaten', 'provinsi', 'lat', 'long'];

        foreach ($required as $field) {
            if (! isset($fields[$field])) {
                throw new RuntimeException('Skema layer BNPB Sumatera berubah; field wajib '.$field.' tidak ditemukan.');
            }
        }

        if ($objectIdField !== 'objectid' || ($fields['objectid']['type'] ?? null) !== 'esriFieldTypeOID') {
            throw new RuntimeException('Field object ID layer BNPB Sumatera tidak cocok dengan objectid.');
        }

        return [
            'id' => $fields['objectid']['name'],
            'name' => $fields['titik_pengungsian']['name'],
            'subdistrict' => $fields['kecamatan']['name'],
            'district' => $fields['kabupaten']['name'],
            'province' => $fields['provinsi']['name'],
            'latitude' => $fields['lat']['name'],
            'longitude' => $fields['long']['name'],
        ];
    }

    /** @param array<string, string> $fieldMap
     * @return array<string, mixed>
     */
    private function normalizeFeature(array $feature, array $fieldMap, string $observedAt): array
    {
        $attributes = $feature['attributes'] ?? null;
        if (! is_array($attributes)) {
            throw new RuntimeException('Feature BNPB Sumatera tidak memiliki atribut yang valid.');
        }

        $externalId = $attributes[$fieldMap['id']] ?? null;
        if (! (is_int($externalId) || (is_string($externalId) && ctype_digit($externalId)))) {
            throw new RuntimeException('Feature BNPB Sumatera tidak memiliki objectid yang valid.');
        }

        $rawName = $attributes[$fieldMap['name']] ?? null;
        $name = is_string($rawName) ? trim($rawName) : '';
        $validName = $name !== '' && mb_strlen($name) <= 255;
        $rawLatitude = $attributes[$fieldMap['latitude']] ?? null;
        $rawLongitude = $attributes[$fieldMap['longitude']] ?? null;
        $coordinateStatus = $this->coordinateStatus($rawLatitude, $rawLongitude);
        $sourceAttributes = [
            'name' => $rawName,
            'subdistrict' => $attributes[$fieldMap['subdistrict']] ?? null,
            'district' => $attributes[$fieldMap['district']] ?? null,
            'province' => $attributes[$fieldMap['province']] ?? null,
            'latitude' => $rawLatitude,
            'longitude' => $rawLongitude,
        ];
        $payload = [
            'record_type' => 'bnpb_sumatra_evacuation_point_candidate',
            'provider' => 'BNPB',
            'layer_url' => self::SERVICE_URL,
            'layer_object_id' => (string) $externalId,
            'retrieved_at' => $observedAt,
            'source_attributes' => $sourceAttributes,
            'coordinate_status' => $coordinateStatus,
            'coordinate_review_status' => 'needs_manual_review',
            'spatial_reference' => 'EPSG:4326',
        ];
        $contentJson = json_encode([
            'external_record_id' => (string) $externalId,
            'source_attributes' => $sourceAttributes,
            'coordinate_status' => $coordinateStatus,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return [
            'external_record_id' => (string) $externalId,
            'record_key' => hash('sha256', self::SERVICE_URL.'|objectid|'.$externalId),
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

    /** @return array<string, string> */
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

    /** @return array<string, mixed> */
    private function getJson(string $url, array $query): array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(30)->get($url, $query)->throw();
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Koneksi ke layer titik BNPB Sumatera gagal.', previous: $exception);
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Layer titik BNPB Sumatera tidak mengembalikan JSON yang valid.');
        }

        if (isset($json['error'])) {
            $code = is_array($json['error']) ? ($json['error']['code'] ?? 'unknown') : 'unknown';
            throw new RuntimeException('Layanan ArcGIS BNPB Sumatera mengembalikan error '.$code.'.');
        }

        return $json;
    }
}
