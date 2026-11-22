<?php

namespace Tests\Feature;

use App\Services\BnpbArcGisCandidateSyncService;
use App\Services\EvacuationSourceAdapters\BnpbSumatraEvacuationPointsAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BnpbSumatraEvacuationSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_collects_all_bounded_batches_and_keeps_regional_provenance_without_writes(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $path = rtrim((string) parse_url($request->url(), PHP_URL_PATH), '/');
            $layerPath = rtrim((string) parse_url(BnpbSumatraEvacuationPointsAdapter::SERVICE_URL, PHP_URL_PATH), '/');

            if ($path === $layerPath) {
                return Http::response([
                    'type' => 'Feature Layer',
                    'geometryType' => 'esriGeometryPoint',
                    'objectIdField' => 'objectid',
                    'maxRecordCount' => 1,
                    'advancedQueryCapabilities' => ['supportsPagination' => true],
                    'fields' => [
                        ['name' => 'objectid', 'type' => 'esriFieldTypeOID'],
                        ['name' => 'titik_pengungsian', 'type' => 'esriFieldTypeString'],
                        ['name' => 'kecamatan', 'type' => 'esriFieldTypeString'],
                        ['name' => 'kabupaten', 'type' => 'esriFieldTypeString'],
                        ['name' => 'provinsi', 'type' => 'esriFieldTypeString'],
                        ['name' => 'lat', 'type' => 'esriFieldTypeDouble'],
                        ['name' => 'long', 'type' => 'esriFieldTypeDouble'],
                    ],
                ]);
            }

            $query = $request->data();
            if ($path !== $layerPath.'/query') {
                return Http::response(['error' => ['code' => 404]], 404);
            }

            if (($query['returnCountOnly'] ?? null) === 'true') {
                return Http::response(['count' => 2]);
            }

            if (($query['returnIdsOnly'] ?? null) === 'true') {
                return Http::response(['objectIdFieldName' => 'objectid', 'objectIds' => [7, 8]]);
            }

            $records = [
                7 => ['name' => 'Titik A', 'district' => 'Kota Padang', 'latitude' => -0.95, 'longitude' => 100.36],
                8 => ['name' => 'Titik A', 'district' => 'Kota Padang', 'latitude' => -0.22, 'longitude' => 100.17],
            ];
            $features = [];
            foreach (explode(',', (string) ($query['objectIds'] ?? '')) as $id) {
                if (isset($records[(int) $id])) {
                    $record = $records[(int) $id];
                    $features[] = ['attributes' => [
                        'objectid' => (int) $id,
                        'titik_pengungsian' => $record['name'],
                        'kecamatan' => null,
                        'kabupaten' => $record['district'],
                        'provinsi' => 'Sumatera Barat',
                        'lat' => $record['latitude'],
                        'long' => $record['longitude'],
                    ]];
                }
            }

            return Http::response(['features' => $features]);
        });

        $boundingBox = ['west' => 90.0, 'south' => -11.0, 'east' => 142.0, 'north' => 6.0];
        $result = app(BnpbArcGisCandidateSyncService::class)->previewSumatra(200, $boundingBox);

        $this->assertSame('preview', $result['status']);
        $this->assertSame(BnpbArcGisCandidateSyncService::SUMATRA_SOURCE_SLUG, $result['source_slug']);
        $this->assertSame(2, $result['provider_total_count']);
        $this->assertSame(2, $result['records_fetched']);
        $this->assertSame(2, $result['planned_created']);
        $this->assertSame(2, $result['feature_query_count']);
        $this->assertSame(1, $result['effective_batch_size']);
        $this->assertSame(['Sumatera Barat' => 2], $result['region_distribution']);
        $this->assertSame(['Sumatera Barat / Kota Padang' => 2], $result['administrative_distribution']);
        $this->assertSame(['available' => 2], $result['coordinate_status_counts']);
        $this->assertSame(1, $result['possible_duplicate_name_admin_groups']);
        $this->assertSame(1, $result['possible_duplicate_name_admin_excess_records']);
        $this->assertDatabaseCount('external_data_sources', 0);
        $this->assertDatabaseCount('external_evacuation_records', 0);
        $this->assertDatabaseCount('evacuation_posts', 0);
        Http::assertSentCount(5);
        Http::assertSent(fn (Request $request): bool => str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/query')
            && isset($request->data()['geometry'])
            && $request->data()['geometryType'] === 'esriGeometryEnvelope'
            && $request->data()['inSR'] === '4326');
    }
}
