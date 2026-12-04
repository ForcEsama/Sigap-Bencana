<?php

namespace App\Services;

use App\Models\ExternalDataSource;
use App\Models\ExternalDataSyncRun;
use App\Models\ExternalEvacuationRecord;
use App\Services\EvacuationSourceAdapters\BnpbArcGisDisplacementPostAdapter;
use App\Services\EvacuationSourceAdapters\BnpbSumatraEvacuationPointsAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BnpbArcGisCandidateSyncService
{
    public const SOURCE_SLUG = 'bnpb-arcgis-pos-pengungsi';

    public const SUMATRA_SOURCE_SLUG = 'bnpb-arcgis-titik-pengungsian-sumatera';

    public function __construct(
        private readonly BnpbArcGisDisplacementPostAdapter $adapter,
        private readonly BnpbSumatraEvacuationPointsAdapter $sumatraAdapter,
    ) {}

    /**
     * @return array{status: string, source_slug: string, batches: int, records_fetched: int, planned_created: int, unchanged: int, conflicts: int, rejected: int}
     */
    public function preview(int $batchSize = 200, ?array $boundingBox = null): array
    {
        return $this->process(
            $batchSize,
            false,
            $boundingBox,
            $this->adapter,
            self::SOURCE_SLUG,
            $this->sourceProfile(
                self::SOURCE_SLUG,
                BnpbArcGisDisplacementPostAdapter::SERVICE_URL,
                'BNPB Pos Pengungsian (ArcGIS)',
                'incident_displacement_posts',
                ['fid', 'pos_pengun', 'tipe_pos_p', 'latitude', 'longitude'],
                ['object_id_stability_not_guaranteed', 'observed_feature_coverage_is_regional_not_comprehensive', 'reuse_terms_unconfirmed'],
            ),
        );
    }

    /** @param array{west: float, south: float, east: float, north: float}|null $boundingBox
     * @return array<string, mixed>
     */
    public function previewSumatra(int $batchSize = 200, ?array $boundingBox = null): array
    {
        return $this->process(
            $batchSize,
            false,
            $boundingBox,
            $this->sumatraAdapter,
            self::SUMATRA_SOURCE_SLUG,
            $this->sourceProfile(
                self::SUMATRA_SOURCE_SLUG,
                BnpbSumatraEvacuationPointsAdapter::SERVICE_URL,
                'BNPB Titik Pengungsian Sumatera (ArcGIS)',
                'regional_evacuation_points',
                ['objectid', 'titik_pengungsian', 'kecamatan', 'kabupaten', 'provinsi', 'lat', 'long'],
                ['object_id_is_layer_oid_not_cross_publication_guaranteed', 'no_provider_update_timestamp_field', 'reuse_terms_unconfirmed'],
            ),
        );
    }

    /**
     * @return array{status: string, source_slug: string, run_uuid: string, batches: int, records_fetched: int, records_created: int, unchanged: int, conflicts: int, rejected: int}
     */
    public function apply(int $batchSize = 200, ?array $boundingBox = null): array
    {
        if (! Schema::hasTable('external_data_sync_runs')) {
            throw new RuntimeException('Tabel external_data_sync_runs belum tersedia. Siapkan dan aktifkan migration terpisah setelah persetujuan; tidak ada data yang ditulis.');
        }

        return $this->process(
            $batchSize,
            true,
            $boundingBox,
            $this->adapter,
            self::SOURCE_SLUG,
            $this->sourceProfile(
                self::SOURCE_SLUG,
                BnpbArcGisDisplacementPostAdapter::SERVICE_URL,
                'BNPB Pos Pengungsian (ArcGIS)',
                'incident_displacement_posts',
                ['fid', 'pos_pengun', 'tipe_pos_p', 'latitude', 'longitude'],
                ['object_id_stability_not_guaranteed', 'observed_feature_coverage_is_regional_not_comprehensive', 'reuse_terms_unconfirmed'],
            ),
        );
    }

    /** @param array{west: float, south: float, east: float, north: float}|null $boundingBox
     * @return array<string, mixed>
     */
    public function applySumatra(int $batchSize = 200, ?array $boundingBox = null): array
    {
        if (! Schema::hasTable('external_data_sync_runs')) {
            throw new RuntimeException('Tabel external_data_sync_runs belum tersedia. Siapkan dan aktifkan migration terpisah setelah persetujuan; tidak ada data yang ditulis.');
        }

        return $this->process(
            $batchSize,
            true,
            $boundingBox,
            $this->sumatraAdapter,
            self::SUMATRA_SOURCE_SLUG,
            $this->sourceProfile(
                self::SUMATRA_SOURCE_SLUG,
                BnpbSumatraEvacuationPointsAdapter::SERVICE_URL,
                'BNPB Titik Pengungsian Sumatera (ArcGIS)',
                'regional_evacuation_points',
                ['objectid', 'titik_pengungsian', 'kecamatan', 'kabupaten', 'provinsi', 'lat', 'long'],
                ['object_id_is_layer_oid_not_cross_publication_guaranteed', 'no_provider_update_timestamp_field', 'reuse_terms_unconfirmed'],
            ),
        );
    }

    /** @return array<string, mixed> */
    private function process(
        int $batchSize,
        bool $apply,
        ?array $boundingBox,
        BnpbArcGisDisplacementPostAdapter|BnpbSumatraEvacuationPointsAdapter $adapter,
        string $sourceSlug,
        array $profile,
    ): array {
        if ($batchSize < 1 || $batchSize > 1000) {
            throw new RuntimeException('Ukuran batch harus berada pada rentang 1 sampai 1000.');
        }

        $source = ExternalDataSource::query()->where('slug', $sourceSlug)->first();
        if ($source !== null && ($source->source_type !== 'arcgis'
            || $source->base_url !== $profile['base_url'])) {
            throw new RuntimeException('Identitas sumber BNPB yang tersimpan berbeda dari layer adapter; sinkronisasi dihentikan.');
        }

        $summary = [
            'status' => 'preview',
            'source_slug' => $sourceSlug,
            'batches' => 0,
            'records_fetched' => 0,
            'planned_created' => 0,
            'records_created' => 0,
            'unchanged' => 0,
            'conflicts' => 0,
            'rejected' => 0,
            'provider_object_ids' => 0,
            'provider_total_count' => 0,
            'source_max_record_count' => null,
            'source_supports_pagination' => null,
            'requested_batch_size' => $batchSize,
            'effective_batch_size' => $batchSize,
            'feature_query_count' => 0,
            'query_request_count' => 0,
            'pagination_mode' => 'all_object_ids_then_bounded_batches',
            'scope' => $boundingBox === null ? 'national_layer_query' : 'bounding_box_query',
            'bounding_box' => $boundingBox,
            'object_id_field' => 'not_available',
            'coordinate_status_counts' => [],
            'region_distribution' => 'not_provided_by_layer_attributes',
            'administrative_distribution' => [],
            'possible_duplicate_name_admin_groups' => 0,
            'possible_duplicate_name_admin_excess_records' => 0,
        ];
        $run = null;
        $sourceIdentityCounts = [];

        if ($apply) {
            $source = $this->sourceForApply($source, $profile);
            $run = ExternalDataSyncRun::query()->create([
                'external_data_source_id' => $source->getKey(),
                'run_uuid' => (string) Str::uuid(),
                'status' => ExternalDataSyncRun::STATUS_RUNNING,
                'started_at' => now(),
            ]);
            $summary['status'] = 'running';
            $summary['run_uuid'] = $run->run_uuid;
        }

        try {
            $querySummaryReceived = false;

            foreach ($adapter->fetchBatches($batchSize, $boundingBox) as $batch) {
                if (! $querySummaryReceived) {
                    $summary['provider_total_count'] = $batch['provider_total_count'];
                    $summary['provider_object_ids'] = $batch['object_ids_total'];
                    $summary['source_max_record_count'] = $batch['max_record_count'];
                    $summary['source_supports_pagination'] = $batch['supports_pagination'];
                    $summary['requested_batch_size'] = $batch['requested_batch_size'];
                    $summary['effective_batch_size'] = $batch['effective_batch_size'];
                    $summary['feature_query_count'] = $batch['feature_query_count'];
                    $summary['query_request_count'] = $batch['query_request_count'];
                    $summary['object_id_field'] = $batch['object_id_field'];
                    $querySummaryReceived = true;
                }

                if ($batch['features'] !== []) {
                    $summary['batches']++;
                }

                $summary['records_fetched'] += count($batch['features']);

                foreach ($batch['features'] as $feature) {
                    $coordinateStatus = data_get($feature, 'normalized_payload.coordinate_status', 'unknown');
                    $summary['coordinate_status_counts'][$coordinateStatus] = ($summary['coordinate_status_counts'][$coordinateStatus] ?? 0) + 1;
                    $this->countAdministrativeDistribution($summary, $feature);
                    $this->countSourceIdentity($sourceIdentityCounts, $feature);

                    if (! $feature['is_valid_name']) {
                        $summary['rejected']++;

                        continue;
                    }

                    if ($apply) {
                        $outcome = $this->persistFeature($source, $feature, $batch['observed_at']);
                    } else {
                        $outcome = $this->previewFeature($source, $feature);
                    }

                    if ($outcome === 'created') {
                        $summary[$apply ? 'records_created' : 'planned_created']++;
                    } else {
                        $summary[$outcome]++;
                    }
                }

                if ($run !== null) {
                    $this->persistRunProgress($run, $summary);
                }
            }

            foreach ($sourceIdentityCounts as $identityCount) {
                if ($identityCount > 1) {
                    $summary['possible_duplicate_name_admin_groups']++;
                    $summary['possible_duplicate_name_admin_excess_records'] += $identityCount - 1;
                }
            }
        } catch (Throwable $exception) {
            if ($run !== null) {
                $failureStatus = $summary['records_fetched'] > 0 || $summary['records_created'] > 0
                    ? ExternalDataSyncRun::STATUS_PARTIAL
                    : ExternalDataSyncRun::STATUS_FAILED;
                $this->finishRun($run, $summary, $failureStatus, 'provider_or_persistence_error');
            }

            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException('Sinkronisasi BNPB terhenti. Periksa sync run untuk mengetahui apakah batch sebelumnya sudah diproses.', previous: $exception);
        }

        $hasIssues = $summary['conflicts'] > 0 || $summary['rejected'] > 0;
        $summary['status'] = $apply
            ? ($hasIssues ? ExternalDataSyncRun::STATUS_PARTIAL : ExternalDataSyncRun::STATUS_SUCCEEDED)
            : 'preview';

        if ($run !== null) {
            $this->finishRun($run, $summary, $summary['status']);
        }

        return $summary;
    }

    private function sourceForApply(?ExternalDataSource $source, array $profile): ExternalDataSource
    {
        if ($source !== null) {
            return $source;
        }

        return ExternalDataSource::query()->create([
            'name' => $profile['name'],
            'slug' => $profile['slug'],
            'source_type' => 'arcgis',
            'provider_name' => 'Badan Nasional Penanggulangan Bencana',
            'base_url' => $profile['base_url'],
            'attribution' => 'BNPB ArcGIS REST; gunakan atribusi sumber pada setiap tampilan. Ketentuan redistribusi belum dikonfirmasi.',
            'license_name' => null,
            'owner_name' => 'BNPB',
            'is_active' => false,
            'config' => [
                'feed_kind' => $profile['feed_kind'],
                'operational_shelter_registry' => false,
                'scheduled_sync_enabled' => false,
                'field_allowlist' => $profile['field_allowlist'],
                'limitations' => $profile['limitations'],
            ],
        ]);
    }

    /** @param array<string, mixed> $summary
     * @param  array<string, mixed>  $feature
     */
    private function countAdministrativeDistribution(array &$summary, array $feature): void
    {
        $attributes = data_get($feature, 'normalized_payload.source_attributes', []);
        $province = trim((string) ($attributes['province'] ?? $attributes['provinsi'] ?? ''));
        $district = trim((string) ($attributes['district'] ?? $attributes['kabupaten'] ?? ''));

        if ($province === '' && $district === '') {
            return;
        }

        if (is_string($summary['region_distribution'])) {
            $summary['region_distribution'] = [];
        }

        $provinceLabel = $province !== '' ? $province : '(provinsi tidak tersedia)';
        $summary['region_distribution'][$provinceLabel] = ($summary['region_distribution'][$provinceLabel] ?? 0) + 1;
        $districtLabel = $provinceLabel.' / '.($district !== '' ? $district : '(kabupaten/kota tidak tersedia)');
        $summary['administrative_distribution'][$districtLabel] = ($summary['administrative_distribution'][$districtLabel] ?? 0) + 1;
    }

    /** @param array<string, int> $identityCounts
     * @param  array<string, mixed>  $feature
     */
    private function countSourceIdentity(array &$identityCounts, array $feature): void
    {
        $attributes = data_get($feature, 'normalized_payload.source_attributes', []);
        $name = mb_strtolower(trim((string) ($attributes['name'] ?? '')));
        $province = mb_strtolower(trim((string) ($attributes['province'] ?? $attributes['provinsi'] ?? '')));
        $district = mb_strtolower(trim((string) ($attributes['district'] ?? $attributes['kabupaten'] ?? '')));

        if ($name === '' || ($province === '' && $district === '')) {
            return;
        }

        $identityKey = hash('sha256', $province.'|'.$district.'|'.$name);
        $identityCounts[$identityKey] = ($identityCounts[$identityKey] ?? 0) + 1;
    }

    /** @param list<string> $fieldAllowlist
     * @param  list<string>  $limitations
     * @return array<string, mixed>
     */
    private function sourceProfile(
        string $slug,
        string $baseUrl,
        string $name,
        string $feedKind,
        array $fieldAllowlist,
        array $limitations,
    ): array {
        return compact('slug', 'baseUrl', 'name', 'feedKind', 'fieldAllowlist', 'limitations') + [
            'base_url' => $baseUrl,
            'feed_kind' => $feedKind,
            'field_allowlist' => $fieldAllowlist,
        ];
    }

    /** @param array<string, mixed> $feature */
    private function previewFeature(?ExternalDataSource $source, array $feature): string
    {
        if ($source === null) {
            return 'created';
        }

        $existing = ExternalEvacuationRecord::query()
            ->where('external_data_source_id', $source->getKey())
            ->where('record_key', $feature['record_key'])
            ->first();

        if ($existing === null) {
            return 'created';
        }

        return hash_equals(
            (string) data_get($existing->normalized_payload, 'source_content_sha256', ''),
            $feature['content_sha256'],
        ) ? 'unchanged' : 'conflicts';
    }

    /** @param array<string, mixed> $feature */
    private function persistFeature(ExternalDataSource $source, array $feature, string $observedAt): string
    {
        return DB::transaction(function () use ($source, $feature, $observedAt): string {
            ExternalDataSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $existing = ExternalEvacuationRecord::query()
                ->where('external_data_source_id', $source->getKey())
                ->where('record_key', $feature['record_key'])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return hash_equals(
                    (string) data_get($existing->normalized_payload, 'source_content_sha256', ''),
                    $feature['content_sha256'],
                ) ? 'unchanged' : 'conflicts';
            }

            $payload = $feature['normalized_payload'];
            $payload['source_content_sha256'] = $feature['content_sha256'];
            $record = new ExternalEvacuationRecord([
                'external_data_source_id' => $source->getKey(),
                'evacuation_post_id' => null,
                'external_record_id' => $feature['external_record_id'],
                'record_key' => $feature['record_key'],
                'name' => $feature['name'],
                'address' => null,
                'description' => null,
                'latitude' => $feature['latitude'],
                'longitude' => $feature['longitude'],
                'normalized_payload' => $payload,
                'source_observed_at' => $observedAt,
                'first_seen_at' => $observedAt,
                'last_seen_at' => $observedAt,
                'verification_status' => 'pending_review',
            ]);
            $record->forceFill([
                'submitted_by' => null,
                'revision_of_record_id' => null,
                'revision_group_key' => (string) Str::uuid(),
                'revision_number' => 1,
                'proposal_target_evacuation_post_id' => null,
            ])->save();

            return 'created';
        });
    }

    /** @param array<string, mixed> $summary */
    private function persistRunProgress(ExternalDataSyncRun $run, array $summary): void
    {
        $run->forceFill([
            'records_fetched' => $summary['records_fetched'],
            'records_created' => $summary['records_created'],
            'records_unchanged' => $summary['unchanged'],
            'records_conflicted' => $summary['conflicts'],
            'records_rejected' => $summary['rejected'],
            'summary' => [
                'batch_count' => $summary['batches'],
                'provider_object_ids' => $summary['provider_object_ids'],
                'provider_total_count' => $summary['provider_total_count'],
                'source_max_record_count' => $summary['source_max_record_count'],
                'source_supports_pagination' => $summary['source_supports_pagination'],
                'requested_batch_size' => $summary['requested_batch_size'],
                'effective_batch_size' => $summary['effective_batch_size'],
                'feature_query_count' => $summary['feature_query_count'],
                'query_request_count' => $summary['query_request_count'],
                'pagination_mode' => $summary['pagination_mode'],
                'scope' => $summary['scope'],
                'bounding_box' => $summary['bounding_box'],
                'object_id_field' => $summary['object_id_field'],
                'coordinate_status_counts' => $summary['coordinate_status_counts'],
                'region_distribution' => $summary['region_distribution'],
                'administrative_distribution' => $summary['administrative_distribution'],
                'possible_duplicate_name_admin_groups' => $summary['possible_duplicate_name_admin_groups'],
                'possible_duplicate_name_admin_excess_records' => $summary['possible_duplicate_name_admin_excess_records'],
            ],
        ])->save();
    }

    /** @param array<string, mixed> $summary */
    private function finishRun(ExternalDataSyncRun $run, array $summary, string $status, ?string $errorCode = null): void
    {
        $run->forceFill([
            'status' => $status,
            'finished_at' => now(),
            'records_fetched' => $summary['records_fetched'],
            'records_created' => $summary['records_created'],
            'records_unchanged' => $summary['unchanged'],
            'records_conflicted' => $summary['conflicts'],
            'records_rejected' => $summary['rejected'],
            'error_code' => $errorCode,
            'summary' => [
                'batch_count' => $summary['batches'],
                'provider_object_ids' => $summary['provider_object_ids'],
                'provider_total_count' => $summary['provider_total_count'],
                'source_max_record_count' => $summary['source_max_record_count'],
                'source_supports_pagination' => $summary['source_supports_pagination'],
                'requested_batch_size' => $summary['requested_batch_size'],
                'effective_batch_size' => $summary['effective_batch_size'],
                'feature_query_count' => $summary['feature_query_count'],
                'query_request_count' => $summary['query_request_count'],
                'pagination_mode' => $summary['pagination_mode'],
                'scope' => $summary['scope'],
                'bounding_box' => $summary['bounding_box'],
                'object_id_field' => $summary['object_id_field'],
                'coordinate_status_counts' => $summary['coordinate_status_counts'],
                'region_distribution' => $summary['region_distribution'],
                'administrative_distribution' => $summary['administrative_distribution'],
                'possible_duplicate_name_admin_groups' => $summary['possible_duplicate_name_admin_groups'],
                'possible_duplicate_name_admin_excess_records' => $summary['possible_duplicate_name_admin_excess_records'],
            ],
        ])->save();
    }
}
