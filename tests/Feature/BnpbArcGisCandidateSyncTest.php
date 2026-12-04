<?php

namespace Tests\Feature;

use App\Models\ExternalDataSource;
use App\Models\ExternalDataSyncRun;
use App\Models\ExternalEvacuationRecord;
use App\Services\BnpbArcGisCandidateSyncService;
use App\Services\EvacuationSourceAdapters\BnpbArcGisDisplacementPostAdapter;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BnpbArcGisCandidateSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_fetches_national_layer_batches_without_writing_database_records(): void
    {
        $this->fakeBnpbLayer();

        $result = app(BnpbArcGisCandidateSyncService::class)->preview(1);

        $this->assertSame('preview', $result['status']);
        $this->assertSame(2, $result['records_fetched']);
        $this->assertSame(2, $result['planned_created']);
        $this->assertSame(2, $result['batches']);
        $this->assertSame(2, $result['provider_total_count']);
        $this->assertSame(2, $result['provider_object_ids']);
        $this->assertSame(2, $result['feature_query_count']);
        $this->assertSame(5, $result['query_request_count']);
        $this->assertSame('all_object_ids_then_bounded_batches', $result['pagination_mode']);
        $this->assertDatabaseCount('external_data_sources', 0);
        $this->assertDatabaseCount('external_evacuation_records', 0);
        $this->assertDatabaseCount('external_data_sync_runs', 0);
        $this->assertDatabaseCount('evacuation_posts', 0);
        Http::assertSentCount(5);
    }

    public function test_bounding_box_is_applied_to_count_id_and_feature_queries(): void
    {
        $this->fakeBnpbLayer();

        $result = app(BnpbArcGisCandidateSyncService::class)->preview(2, [
            'west' => 90.0,
            'south' => -11.0,
            'east' => 142.0,
            'north' => 6.0,
        ]);

        $this->assertSame('bounding_box_query', $result['scope']);
        $this->assertSame(2, $result['records_fetched']);
        Http::assertSent(fn (Request $request): bool => str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/query')
            && isset($request->data()['geometry'])
            && $request->data()['geometryType'] === 'esriGeometryEnvelope'
            && $request->data()['inSR'] === '4326'
            && $request->data()['spatialRel'] === 'esriSpatialRelIntersects');
        $this->assertDatabaseCount('external_evacuation_records', 0);
    }

    public function test_mismatched_provider_count_and_id_list_fails_closed(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $path = rtrim((string) parse_url($request->url(), PHP_URL_PATH), '/');
            $layerPath = rtrim((string) parse_url(BnpbArcGisDisplacementPostAdapter::SERVICE_URL, PHP_URL_PATH), '/');

            if ($path === $layerPath) {
                return Http::response([
                    'type' => 'Feature Layer',
                    'geometryType' => 'esriGeometryPoint',
                    'objectIdField' => 'fid',
                    'fields' => [
                        ['name' => 'fid', 'type' => 'esriFieldTypeOID'],
                        ['name' => 'pos_pengun', 'type' => 'esriFieldTypeString'],
                        ['name' => 'latitude', 'type' => 'esriFieldTypeDouble'],
                        ['name' => 'longitude', 'type' => 'esriFieldTypeDouble'],
                    ],
                ]);
            }

            if (($request->data()['returnCountOnly'] ?? null) === 'true') {
                return Http::response(['count' => 3]);
            }

            return Http::response(['objectIdFieldName' => 'fid', 'objectIds' => [101, 102]]);
        });

        $this->expectExceptionMessage('Jumlah ID dan jumlah feature BNPB berbeda');

        app(BnpbArcGisCandidateSyncService::class)->preview();
    }

    public function test_apply_saves_source_provenance_and_pending_candidates_without_operational_posts(): void
    {
        $this->fakeBnpbLayer();

        $result = app(BnpbArcGisCandidateSyncService::class)->apply(2);

        $this->assertSame('succeeded', $result['status']);
        $this->assertSame(2, $result['records_created']);
        $this->assertDatabaseCount('external_data_sources', 1);
        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertDatabaseCount('external_data_sync_runs', 1);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);

        $source = ExternalDataSource::query()->where('slug', BnpbArcGisCandidateSyncService::SOURCE_SLUG)->firstOrFail();
        $this->assertSame('arcgis', $source->source_type);
        $this->assertFalse($source->is_active);
        $this->assertNull($source->license_name);

        $candidate = ExternalEvacuationRecord::query()->where('external_record_id', '101')->firstOrFail();
        $this->assertSame('Posko Contoh A', $candidate->name);
        $this->assertSame('-0.8215000', (string) $candidate->latitude);
        $this->assertSame('100.3365000', (string) $candidate->longitude);
        $this->assertSame('pending_review', $candidate->verification_status);
        $this->assertNull($candidate->submitted_by);
        $this->assertNull($candidate->evacuation_post_id);
        $this->assertNull($candidate->proposal_target_evacuation_post_id);
        $this->assertSame(1, $candidate->revision_number);
        $this->assertNotEmpty($candidate->revision_group_key);
        $this->assertSame('bnpb_displacement_post_candidate', data_get($candidate->normalized_payload, 'record_type'));
        $this->assertSame('available', data_get($candidate->normalized_payload, 'coordinate_status'));
        $this->assertSame('Posko', data_get($candidate->normalized_payload, 'source_attributes.type'));

        $missingCoordinates = ExternalEvacuationRecord::query()->where('external_record_id', '102')->firstOrFail();
        $this->assertNull($missingCoordinates->latitude);
        $this->assertNull($missingCoordinates->longitude);
        $this->assertSame('not_available', data_get($missingCoordinates->normalized_payload, 'coordinate_status'));

        $run = ExternalDataSyncRun::query()->firstOrFail();
        $this->assertSame(2, $run->records_fetched);
        $this->assertSame(2, $run->records_created);
        $this->assertSame(ExternalDataSyncRun::STATUS_SUCCEEDED, $run->status);
    }

    public function test_repeating_identical_source_features_is_idempotent_and_records_run_history(): void
    {
        $this->fakeBnpbLayer();
        $service = app(BnpbArcGisCandidateSyncService::class);
        $service->apply(2);
        $firstPayload = ExternalEvacuationRecord::query()->where('external_record_id', '101')->value('normalized_payload');
        $this->fakeBnpbLayer();

        $result = $service->apply(2);

        $this->assertSame(0, $result['records_created']);
        $this->assertSame(2, $result['unchanged']);
        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertDatabaseCount('external_data_sync_runs', 2);
        $this->assertSame($firstPayload, ExternalEvacuationRecord::query()->where('external_record_id', '101')->value('normalized_payload'));
    }

    public function test_changed_provider_attributes_are_reported_as_conflicts_without_overwriting_candidate(): void
    {
        $name = 'Posko Contoh A';
        $this->fakeBnpbLayer(function () use (&$name): string {
            return $name;
        });
        app(BnpbArcGisCandidateSyncService::class)->apply(2);
        $before = ExternalEvacuationRecord::query()->where('external_record_id', '101')->firstOrFail();
        $oldPayload = $before->normalized_payload;
        $name = 'Nama berubah dari sumber';

        $result = app(BnpbArcGisCandidateSyncService::class)->apply(2);

        $this->assertSame(1, $result['conflicts'], json_encode([
            'summary' => $result,
            'content_hash' => data_get($before->fresh()->normalized_payload, 'source_content_sha256'),
            'name' => $before->fresh()->name,
        ]));
        $this->assertSame(1, $result['unchanged']);
        $this->assertSame('Posko Contoh A', $before->fresh()->name);
        $this->assertSame($oldPayload, $before->fresh()->normalized_payload);
        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_schema_drift_fails_closed_before_candidate_or_source_write(): void
    {
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response([
            'type' => 'Feature Layer',
            'geometryType' => 'esriGeometryPolygon',
            'fields' => [],
            'objectIdField' => 'fid',
        ]));

        $this->expectExceptionMessage('Layer BNPB berubah tipe');

        try {
            app(BnpbArcGisCandidateSyncService::class)->preview();
        } finally {
            $this->assertDatabaseCount('external_data_sources', 0);
            $this->assertDatabaseCount('external_evacuation_records', 0);
            $this->assertDatabaseCount('evacuation_posts', 0);
        }
    }

    public function test_feature_without_a_source_name_is_counted_as_rejected_without_fabricating_a_label(): void
    {
        $this->fakeBnpbLayer('');

        $result = app(BnpbArcGisCandidateSyncService::class)->preview(2);

        $this->assertSame(2, $result['records_fetched']);
        $this->assertSame(1, $result['rejected']);
        $this->assertSame(1, $result['planned_created']);
        $this->assertDatabaseCount('external_evacuation_records', 0);
    }

    private function fakeBnpbLayer(string|Closure $firstName = 'Posko Contoh A'): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($firstName) {
            $path = rtrim((string) parse_url($request->url(), PHP_URL_PATH), '/');
            $layerPath = rtrim((string) parse_url(BnpbArcGisDisplacementPostAdapter::SERVICE_URL, PHP_URL_PATH), '/');

            if ($path === $layerPath) {
                return Http::response([
                    'type' => 'Feature Layer',
                    'geometryType' => 'esriGeometryPoint',
                    'objectIdField' => 'fid',
                    'maxRecordCount' => 1,
                    'fields' => [
                        ['name' => 'fid', 'type' => 'esriFieldTypeOID'],
                        ['name' => 'pos_pengun', 'type' => 'esriFieldTypeString'],
                        ['name' => 'tipe_pos_p', 'type' => 'esriFieldTypeString'],
                        ['name' => 'latitude', 'type' => 'esriFieldTypeDouble'],
                        ['name' => 'longitude', 'type' => 'esriFieldTypeDouble'],
                    ],
                ]);
            }

            $query = $request->data();
            if ($path !== $layerPath.'/query') {
                return Http::response(['error' => ['code' => 404]], 404);
            }

            if (($query['returnIdsOnly'] ?? null) === 'true') {
                return Http::response(['objectIdFieldName' => 'fid', 'objectIds' => [101, 102]]);
            }

            if (($query['returnCountOnly'] ?? null) === 'true') {
                return Http::response(['count' => 2]);
            }

            $features = [];
            foreach (explode(',', (string) ($query['objectIds'] ?? '')) as $id) {
                if ($id === '101') {
                    $features[] = ['attributes' => [
                        'fid' => 101,
                        'pos_pengun' => $firstName instanceof Closure ? $firstName() : $firstName,
                        'tipe_pos_p' => 'Posko',
                        'latitude' => -0.8215,
                        'longitude' => 100.3365,
                    ]];
                } elseif ($id === '102') {
                    $features[] = ['attributes' => [
                        'fid' => 102,
                        'pos_pengun' => 'Posko Contoh B',
                        'tipe_pos_p' => null,
                        'latitude' => null,
                        'longitude' => null,
                    ]];
                }
            }

            return Http::response(['features' => $features]);
        });
    }
}
