<?php

namespace App\Services\EvacuationSourceAdapters;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;

class PuTemporaryEvacuationAssetAdapter
{
    public const RESOURCE_URL = 'https://data.pu.go.id/sites/default/files/geojson/ast_tempatevakuasisementara_fulltable.geojson';

    private const MAX_RESPONSE_BYTES = 10485760;

    /**
     * @return array{retrieved_at: string, resource_sha256: string, last_modified: ?string, crs: string, features: list<array<string, mixed>>}
     */
    public function fetch(): array
    {
        try {
            $response = Http::accept('application/geo+json, application/json')
                ->connectTimeout(5)
                ->timeout(45)
                ->get(self::RESOURCE_URL)
                ->throw();
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Resource GeoJSON PU tidak dapat dihubungi.', previous: $exception);
        }

        $body = $response->body();
        if (strlen($body) > self::MAX_RESPONSE_BYTES) {
            throw new RuntimeException('Ukuran resource GeoJSON PU melampaui batas aman 10 MiB.');
        }

        $contentType = strtolower((string) $response->header('Content-Type'));
        if (! str_contains($contentType, 'geo+json') && ! str_contains($contentType, 'json')) {
            throw new RuntimeException('Resource PU tidak mengembalikan content type JSON.');
        }

        try {
            $document = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Resource GeoJSON PU memiliki JSON yang tidak valid.', previous: $exception);
        }

        if (! is_array($document)
            || ($document['type'] ?? null) !== 'FeatureCollection'
            || ! is_array($document['features'] ?? null)) {
            throw new RuntimeException('Struktur resource PU berubah; FeatureCollection tidak ditemukan.');
        }

        $crs = strtoupper((string) data_get($document, 'crs.properties.name', ''));
        if (! in_array($crs, ['EPSG:4326', 'URN:OGC:DEF:CRS:OGC:1.3:CRS84'], true)) {
            throw new RuntimeException('CRS resource PU tidak dapat dipastikan sebagai koordinat WGS84.');
        }

        $retrievedAt = now()->toIso8601String();
        $features = [];
        $uids = [];

        foreach ($document['features'] as $index => $feature) {
            if (! is_array($feature) || ! is_array($feature['properties'] ?? null)) {
                throw new RuntimeException('Feature PU pada urutan '.($index + 1).' tidak memiliki properties yang valid.');
            }

            $normalized = $this->normalizeFeature($feature, $retrievedAt, $crs);
            $normalized['normalized_payload']['resource_last_modified'] = $response->header('Last-Modified');
            $normalized['normalized_payload']['resource_sha256'] = hash('sha256', $body);
            if ($normalized['external_record_id'] === '') {
                throw new RuntimeException('Feature PU tidak memiliki UID stabil; sinkronisasi dihentikan.');
            }

            if (isset($uids[$normalized['external_record_id']])) {
                throw new RuntimeException('Resource PU mengandung UID duplikat; tidak ada pemilihan record secara arbitrer.');
            }

            $uids[$normalized['external_record_id']] = true;
            $features[] = $normalized;
        }

        return [
            'retrieved_at' => $retrievedAt,
            'resource_sha256' => hash('sha256', $body),
            'last_modified' => $response->header('Last-Modified'),
            'crs' => $crs,
            'features' => $features,
        ];
    }

    /** @return array<string, mixed> */
    private function normalizeFeature(array $feature, string $retrievedAt, string $crs): array
    {
        $properties = $feature['properties'];
        $sourceAttributes = [];
        foreach ([
            'uid', 'objectid', 'nm_dat_das', 'nm_balai', 'provinsi', 'kd_prov', 'kab_kota', 'kecamatan',
            'kel_desa', 'koord_x', 'koord_y', 'tujuan', 'keterangan', 'thn_bangun', 'last_sync', 'updated',
        ] as $field) {
            $sourceAttributes[$field] = $properties[$field] ?? null;
        }

        $externalId = trim((string) ($properties['uid'] ?? ''));
        $sourceName = is_string($properties['nm_dat_das'] ?? null) ? trim($properties['nm_dat_das']) : '';
        $nameProvided = $sourceName !== '' && mb_strlen($sourceName) <= 255;
        $name = $nameProvided ? $sourceName : 'Rekaman sumber PU TEA: '.$externalId;
        $coordinates = $this->coordinates($feature['geometry'] ?? null, $properties, $crs);
        $payload = [
            'record_type' => 'pu_temporary_evacuation_asset_candidate',
            'provider' => 'Kementerian Pekerjaan Umum',
            'resource_url' => self::RESOURCE_URL,
            'retrieved_at' => $retrievedAt,
            'resource_last_modified' => null,
            'resource_crs' => $crs,
            'external_uid' => $externalId,
            'source_name_status' => $nameProvided ? 'provided_by_nm_dat_das' : 'not_provided_record_label_uses_uid',
            'coordinate_status' => $coordinates['status'],
            'administrative_attributes_status' => 'source_provided_labels_not_boundary_verified',
            'operational_status_not_derived' => true,
            'source_attributes' => $sourceAttributes,
        ];
        $canonical = json_encode([
            'uid' => $externalId,
            'source_attributes' => $sourceAttributes,
            'geometry' => $feature['geometry'] ?? null,
            'coordinates' => $coordinates,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return [
            'external_record_id' => $externalId,
            'record_key' => hash('sha256', 'pu-tea-geojson|uid|'.$externalId),
            'name' => $name,
            'description' => is_string($properties['tujuan'] ?? null) && trim($properties['tujuan']) !== ''
                ? trim($properties['tujuan'])
                : null,
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
            'province_label' => is_string($properties['provinsi'] ?? null) ? trim($properties['provinsi']) : null,
            'source_updated_at' => $this->sourceTimestamp($properties['updated'] ?? null),
            'normalized_payload' => $payload,
            'content_sha256' => hash('sha256', $canonical),
        ];
    }

    /** @return array{status: string, latitude: ?float, longitude: ?float, raw_geometry_type: ?string} */
    private function coordinates(mixed $geometry, array $properties, string $crs): array
    {
        $latitude = $properties['koord_y'] ?? null;
        $longitude = $properties['koord_x'] ?? null;
        $geometryType = is_array($geometry) && is_string($geometry['type'] ?? null) ? $geometry['type'] : null;

        if ($geometryType === 'Point' && is_array($geometry['coordinates'] ?? null)) {
            [$longitude, $latitude] = array_pad($geometry['coordinates'], 2, null);
        }

        if ($latitude === null && $longitude === null) {
            return ['status' => 'not_available', 'latitude' => null, 'longitude' => null, 'raw_geometry_type' => $geometryType];
        }

        if (! in_array($crs, ['EPSG:4326', 'URN:OGC:DEF:CRS:OGC:1.3:CRS84'], true)
            || ! is_numeric($latitude)
            || ! is_numeric($longitude)
            || ! is_finite((float) $latitude)
            || ! is_finite((float) $longitude)
            || (float) $latitude < -90
            || (float) $latitude > 90
            || (float) $longitude < -180
            || (float) $longitude > 180) {
            return ['status' => 'invalid_or_unsupported', 'latitude' => null, 'longitude' => null, 'raw_geometry_type' => $geometryType];
        }

        return [
            'status' => 'available',
            'latitude' => round((float) $latitude, 7),
            'longitude' => round((float) $longitude, 7),
            'raw_geometry_type' => $geometryType,
        ];
    }

    private function sourceTimestamp(mixed $timestamp): ?string
    {
        if (! is_numeric($timestamp)) {
            return null;
        }

        $milliseconds = (int) $timestamp;
        if ($milliseconds < 100000000000 || $milliseconds > 4102444800000) {
            return null;
        }

        return Carbon::createFromTimestampMs($milliseconds)->toIso8601String();
    }
}
