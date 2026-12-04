<?php

namespace Tests\Feature;

use App\Models\ExternalDataSource;
use App\Models\ExternalDataSyncRun;
use App\Models\ExternalEvacuationRecord;
use App\Services\EvacuationSourceAdapters\PuTemporaryEvacuationAssetAdapter;
use App\Services\PuTemporaryEvacuationCandidateSyncService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PuTemporaryEvacuationCandidateSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_reports_province_distribution_without_writing_candidates(): void
    {
        $this->fakePuResource();

        $result = app(PuTemporaryEvacuationCandidateSyncService::class)->preview();

        $this->assertSame('preview', $result['status']);
        $this->assertSame(2, $result['records_fetched']);
        $this->assertSame(2, $result['planned_created']);
        $this->assertSame(['Maluku Utara' => 1, 'Sumatera Barat' => 1], $result['province_counts']);
        $this->assertDatabaseCount('external_data_sources', 0);
        $this->assertDatabaseCount('external_evacuation_records', 0);
        $this->assertDatabaseCount('external_data_sync_runs', 0);
        Http::assertSentCount(1);
    }

    public function test_apply_creates_pending_candidates_with_provider_uid_and_no_fabricated_coordinates(): void
    {
        $this->fakePuResource();

        $result = app(PuTemporaryEvacuationCandidateSyncService::class)->apply();

        $this->assertSame(ExternalDataSyncRun::STATUS_SUCCEEDED, $result['status']);
        $this->assertSame(2, $result['records_created']);
        $this->assertSame(['Maluku Utara' => 1, 'Sumatera Barat' => 1], $result['province_counts']);
        $this->assertDatabaseCount('external_data_sources', 1);
        $this->assertDatabaseCount('external_data_sync_runs', 1);
        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertDatabaseCount('evacuation_posts', 0);

        $source = ExternalDataSource::query()->where('slug', PuTemporaryEvacuationCandidateSyncService::SOURCE_SLUG)->firstOrFail();
        $this->assertSame('geojson', $source->source_type);
        $this->assertNull($source->license_name);
        $this->assertFalse($source->is_active);

        $candidate = ExternalEvacuationRecord::query()->where('external_record_id', 'uid-prov-1')->firstOrFail();
        $this->assertSame('Pembangunan TES Kecamatan S', $candidate->name);
        $this->assertSame('pending_review', $candidate->verification_status);
        $this->assertSame('Sumatera Barat', data_get($candidate->normalized_payload, 'source_attributes.provinsi'));
        $this->assertSame('1371', data_get($candidate->normalized_payload, 'source_attributes.kd_prov'));
        $this->assertSame('not_available', data_get($candidate->normalized_payload, 'coordinate_status'));
        $this->assertSame(64, strlen(data_get($candidate->normalized_payload, 'resource_sha256')));
        $this->assertNull($candidate->latitude);
        $this->assertNull($candidate->longitude);
        $this->assertNull($candidate->address);
        $this->assertNull($candidate->submitted_by);
        $this->assertNull($candidate->evacuation_post_id);
        $this->assertNull($candidate->proposal_target_evacuation_post_id);
        $this->assertSame(1, $candidate->revision_number);
        $sourceAttributes = data_get($candidate->normalized_payload, 'source_attributes');
        $this->assertArrayNotHasKey('creator', $sourceAttributes);
        $this->assertArrayNotHasKey('updater', $sourceAttributes);
        $this->assertArrayNotHasKey('foto', $sourceAttributes);
        $this->assertArrayNotHasKey('video', $sourceAttributes);
        $this->assertArrayNotHasKey('biaya', $sourceAttributes);

        $unnamedCandidate = ExternalEvacuationRecord::query()->where('external_record_id', 'uid-prov-2')->firstOrFail();
        $this->assertSame('Rekaman sumber PU TEA: uid-prov-2', $unnamedCandidate->name);
        $this->assertSame('not_provided_record_label_uses_uid', data_get($unnamedCandidate->normalized_payload, 'source_name_status'));
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    public function test_reimporting_same_geojson_does_not_duplicate_or_mutate_candidates(): void
    {
        $this->fakePuResource();
        $service = app(PuTemporaryEvacuationCandidateSyncService::class);
        $service->apply();
        $candidate = ExternalEvacuationRecord::query()->where('external_record_id', 'uid-prov-1')->firstOrFail();
        $payload = $candidate->normalized_payload;
        $this->fakePuResource();

        $result = $service->apply();

        $this->assertSame(0, $result['records_created']);
        $this->assertSame(2, $result['unchanged']);
        $this->assertSame($payload, $candidate->fresh()->normalized_payload);
        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertDatabaseCount('external_data_sync_runs', 2);
    }

    public function test_changed_resource_record_is_conflicted_without_overwriting_existing_candidate(): void
    {
        $name = 'Pembangunan TES Kecamatan S';
        $this->fakePuResource(function () use (&$name): string {
            return $name;
        });
        $service = app(PuTemporaryEvacuationCandidateSyncService::class);
        $service->apply();
        $candidate = ExternalEvacuationRecord::query()->where('external_record_id', 'uid-prov-1')->firstOrFail();
        $this->fakePuResource(function () use (&$name): string {
            return $name;
        });
        $name = 'Updated TEA source title';

        $result = $service->apply();

        $this->assertSame(1, $result['conflicts']);
        $this->assertSame(1, $result['unchanged']);
        $this->assertSame('Pembangunan TES Kecamatan S', $candidate->fresh()->name);
        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_duplicate_provider_uid_stops_preview_instead_of_guessing_identity(): void
    {
        $this->fakePuResource(null, true);

        $this->expectExceptionMessage('UID duplikat');

        try {
            app(PuTemporaryEvacuationCandidateSyncService::class)->preview();
        } finally {
            $this->assertDatabaseCount('external_data_sources', 0);
            $this->assertDatabaseCount('external_evacuation_records', 0);
            $this->assertDatabaseCount('evacuation_posts', 0);
        }
    }

    public function test_provider_failure_is_recorded_without_creating_candidates(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            PuTemporaryEvacuationAssetAdapter::RESOURCE_URL => Http::response(['error' => 'unavailable'], 503),
        ]);

        try {
            app(PuTemporaryEvacuationCandidateSyncService::class)->apply();
            $this->fail('Provider failure harus menggagalkan sinkronisasi.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Resource GeoJSON PU gagal diproses', $exception->getMessage());
        }

        $run = ExternalDataSyncRun::query()->firstOrFail();
        $this->assertSame(ExternalDataSyncRun::STATUS_FAILED, $run->status);
        $this->assertSame('provider_fetch_failed', $run->error_code);
        $this->assertSame(0, $run->records_created);
        $this->assertDatabaseCount('external_evacuation_records', 0);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    private function fakePuResource(?Closure $firstName = null, bool $duplicateUid = false): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($firstName, $duplicateUid) {
            $this->assertSame(PuTemporaryEvacuationAssetAdapter::RESOURCE_URL, $request->url());
            $rows = [
                [
                    'uid' => 'uid-prov-1',
                    'objectid' => 1,
                    'nm_dat_das' => $firstName ? $firstName() : 'Pembangunan TES Kecamatan S',
                    'nm_balai' => 'BPPW Sumatera Barat',
                    'provinsi' => 'Sumatera Barat',
                    'kd_prov' => '1371',
                    'kab_kota' => null,
                    'kecamatan' => 'Kecamatan S',
                    'koord_x' => null,
                    'koord_y' => null,
                    'tujuan' => 'Tempat Evakuasi Sementara sesuai sumber PU.',
                    'updated' => 1628068689000,
                    'creator' => 'excluded-creator-value',
                    'updater' => 'excluded-updater-value',
                    'foto' => 'excluded-photo-url',
                    'video' => 'excluded-video-url',
                    'biaya' => 'excluded-financial-value',
                ],
                [
                    'uid' => $duplicateUid ? 'uid-prov-1' : 'uid-prov-2',
                    'objectid' => 2,
                    'nm_dat_das' => null,
                    'nm_balai' => 'BPPW Maluku Utara',
                    'provinsi' => 'Maluku Utara',
                    'kd_prov' => '82',
                    'kab_kota' => null,
                    'kecamatan' => null,
                    'koord_x' => null,
                    'koord_y' => null,
                    'tujuan' => null,
                    'updated' => 1628068689000,
                ],
            ];
            $body = json_encode([
                'type' => 'FeatureCollection',
                'crs' => ['type' => 'name', 'properties' => ['name' => 'EPSG:4326']],
                'features' => array_map(fn (array $properties): array => ['type' => 'Feature', 'geometry' => null, 'properties' => $properties], $rows),
            ], JSON_THROW_ON_ERROR);

            return Http::response($body, 200, [
                'Content-Type' => 'application/geo+json',
                'Last-Modified' => 'Sun, 14 Jul 2024 05:18:24 GMT',
            ]);
        });
    }
}
