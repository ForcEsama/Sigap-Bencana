<?php

namespace App\Services;

use App\Models\ExternalDataSource;
use App\Models\ExternalDataSyncRun;
use App\Models\ExternalEvacuationRecord;
use App\Services\EvacuationSourceAdapters\PuTemporaryEvacuationAssetAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PuTemporaryEvacuationCandidateSyncService
{
    public const SOURCE_SLUG = 'pu-temporary-evacuation-assets';

    public function __construct(private readonly PuTemporaryEvacuationAssetAdapter $adapter) {}

    /** @return array<string, mixed> */
    public function preview(): array
    {
        return $this->process(false);
    }

    /** @return array<string, mixed> */
    public function apply(): array
    {
        if (! Schema::hasTable('external_data_sync_runs')) {
            throw new RuntimeException('Tabel external_data_sync_runs belum tersedia. Siapkan dan aktifkan migration terpisah setelah persetujuan; tidak ada data yang ditulis.');
        }

        return $this->process(true);
    }

    /** @return array<string, mixed> */
    private function process(bool $apply): array
    {
        $source = ExternalDataSource::query()->where('slug', self::SOURCE_SLUG)->first();
        if ($source !== null && ($source->source_type !== 'geojson'
            || $source->base_url !== PuTemporaryEvacuationAssetAdapter::RESOURCE_URL)) {
            throw new RuntimeException('Identitas sumber PU yang tersimpan berbeda dari resource adapter; sinkronisasi dihentikan.');
        }

        $run = null;
        if ($apply) {
            $source ??= $this->sourceForApply();
            $run = ExternalDataSyncRun::query()->create([
                'external_data_source_id' => $source->getKey(),
                'run_uuid' => (string) Str::uuid(),
                'status' => ExternalDataSyncRun::STATUS_RUNNING,
                'started_at' => now(),
            ]);
        }

        try {
            $dataset = $this->adapter->fetch();
        } catch (Throwable $exception) {
            if ($run !== null) {
                $run->forceFill([
                    'status' => ExternalDataSyncRun::STATUS_FAILED,
                    'finished_at' => now(),
                    'error_code' => 'provider_fetch_failed',
                    'summary' => ['failure' => 'provider_fetch_failed'],
                ])->save();
            }

            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException('Resource GeoJSON PU gagal diproses.', previous: $exception);
        }

        $provinceCounts = [];
        foreach ($dataset['features'] as $feature) {
            $province = $feature['province_label'] ?: 'wilayah_tidak_tersedia';
            $provinceCounts[$province] = ($provinceCounts[$province] ?? 0) + 1;
        }
        ksort($provinceCounts);

        $summary = [
            'status' => 'preview',
            'source_slug' => self::SOURCE_SLUG,
            'resource_sha256' => $dataset['resource_sha256'],
            'resource_last_modified' => $dataset['last_modified'] ?? 'not_provided',
            'crs' => $dataset['crs'],
            'records_fetched' => count($dataset['features']),
            'planned_created' => 0,
            'records_created' => 0,
            'unchanged' => 0,
            'conflicts' => 0,
            'rejected' => 0,
            'province_counts' => $provinceCounts,
        ];

        if ($apply) {
            $run->forceFill(['summary' => [
                'resource_sha256' => $dataset['resource_sha256'],
                'resource_last_modified' => $dataset['last_modified'],
                'crs' => $dataset['crs'],
                'province_counts' => $provinceCounts,
            ]])->save();
            $summary['status'] = ExternalDataSyncRun::STATUS_RUNNING;
            $summary['run_uuid'] = $run->run_uuid;

            try {
                foreach (array_chunk($dataset['features'], 50) as $batch) {
                    $created = 0;
                    $unchanged = 0;
                    $conflicts = 0;

                    DB::transaction(function () use ($source, $batch, $dataset, &$created, &$unchanged, &$conflicts): void {
                        ExternalDataSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();

                        foreach ($batch as $feature) {
                            $outcome = $this->persistFeature($source, $feature, $dataset['retrieved_at']);
                            match ($outcome) {
                                'created' => $created++,
                                'unchanged' => $unchanged++,
                                'conflict' => $conflicts++,
                            };
                        }
                    });

                    $summary['records_created'] += $created;
                    $summary['unchanged'] += $unchanged;
                    $summary['conflicts'] += $conflicts;
                    $summary['batches'] = ($summary['batches'] ?? 0) + 1;
                    $this->updateRun($run, $summary, $provinceCounts, $dataset);
                }
            } catch (Throwable $exception) {
                $failureStatus = $summary['records_created'] > 0
                    ? ExternalDataSyncRun::STATUS_PARTIAL
                    : ExternalDataSyncRun::STATUS_FAILED;
                $this->updateRun($run, $summary, $provinceCounts, $dataset, true, 'candidate_persistence_failed', $failureStatus);

                throw new RuntimeException('Sinkronisasi PU terhenti. Periksa sync run; batch yang sudah commit tetap berada pada status kandidat.', previous: $exception);
            }

            $summary['status'] = $summary['conflicts'] > 0 || $summary['rejected'] > 0
                ? ExternalDataSyncRun::STATUS_PARTIAL
                : ExternalDataSyncRun::STATUS_SUCCEEDED;
            $this->updateRun($run, $summary, $provinceCounts, $dataset, true);
        } else {
            foreach ($dataset['features'] as $feature) {
                $outcome = $this->previewFeature($source, $feature);
                if ($outcome === 'created') {
                    $summary['planned_created']++;
                } else {
                    $summary[$outcome === 'conflict' ? 'conflicts' : 'unchanged']++;
                }
            }
        }

        return $summary;
    }

    private function sourceForApply(): ExternalDataSource
    {
        return ExternalDataSource::query()->create([
            'name' => 'Kementerian PU — Master Data Aset Infrastruktur TEA',
            'slug' => self::SOURCE_SLUG,
            'source_type' => 'geojson',
            'provider_name' => 'Kementerian Pekerjaan Umum',
            'base_url' => PuTemporaryEvacuationAssetAdapter::RESOURCE_URL,
            'attribution' => 'Sumber: Kementerian Pekerjaan Umum, Master Data Aset Infrastruktur Tempat Evakuasi Sementara. Ketentuan lisensi/reuse tidak dinyatakan pada katalog yang diperiksa.',
            'license_name' => null,
            'owner_name' => 'Kementerian Pekerjaan Umum',
            'is_active' => false,
            'config' => [
                'feed_kind' => 'temporary_evacuation_asset_candidates',
                'operational_shelter_registry' => false,
                'scheduled_sync_enabled' => false,
                'stable_external_id' => 'uid',
                'field_allowlist' => ['uid', 'objectid', 'nm_dat_das', 'nm_balai', 'provinsi', 'kd_prov', 'kab_kota', 'kecamatan', 'kel_desa', 'koord_x', 'koord_y', 'tujuan', 'keterangan', 'thn_bangun', 'last_sync', 'updated'],
                'limitations' => ['all_current_features_lack_geometry_and_coordinates', 'kab_kota_is_empty_for_current_features', 'reuse_terms_unconfirmed', 'source_row_timestamps_are_historical'],
            ],
        ]);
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

        return hash_equals((string) data_get($existing->normalized_payload, 'source_content_sha256', ''), $feature['content_sha256'])
            ? 'unchanged'
            : 'conflict';
    }

    /** @param array<string, mixed> $feature */
    private function persistFeature(ExternalDataSource $source, array $feature, string $retrievedAt): string
    {
        $existing = ExternalEvacuationRecord::query()
            ->where('external_data_source_id', $source->getKey())
            ->where('record_key', $feature['record_key'])
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            return hash_equals((string) data_get($existing->normalized_payload, 'source_content_sha256', ''), $feature['content_sha256'])
                ? 'unchanged'
                : 'conflict';
        }

        $payload = $feature['normalized_payload'];
        $payload['source_content_sha256'] = $feature['content_sha256'];
        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->getKey(),
            'external_record_id' => $feature['external_record_id'],
            'record_key' => $feature['record_key'],
            'name' => $feature['name'],
            'address' => null,
            'description' => $feature['description'],
            'latitude' => $feature['latitude'],
            'longitude' => $feature['longitude'],
            'normalized_payload' => $payload,
            'source_observed_at' => $feature['source_updated_at'],
            'first_seen_at' => $retrievedAt,
            'last_seen_at' => $retrievedAt,
            'verification_status' => 'pending_review',
        ])->forceFill([
            'evacuation_post_id' => null,
            'submitted_by' => null,
            'revision_of_record_id' => null,
            'revision_group_key' => (string) Str::uuid(),
            'revision_number' => 1,
            'proposal_target_evacuation_post_id' => null,
        ])->save();

        return 'created';
    }

    /** @param array<string, mixed> $summary
     * @param  array<string, int>  $provinceCounts
     * @param  array<string, mixed>  $dataset
     */
    private function updateRun(
        ExternalDataSyncRun $run,
        array $summary,
        array $provinceCounts,
        array $dataset,
        bool $complete = false,
        ?string $errorCode = null,
        ?string $forcedStatus = null,
    ): void {
        $run->forceFill([
            'status' => $forcedStatus ?? ($complete ? $summary['status'] : ExternalDataSyncRun::STATUS_RUNNING),
            'finished_at' => $complete ? now() : null,
            'records_fetched' => $summary['records_fetched'],
            'records_created' => $summary['records_created'],
            'records_unchanged' => $summary['unchanged'],
            'records_conflicted' => $summary['conflicts'],
            'records_rejected' => $summary['rejected'],
            'error_code' => $errorCode,
            'summary' => [
                'batch_count' => $summary['batches'] ?? 0,
                'resource_sha256' => $dataset['resource_sha256'],
                'resource_last_modified' => $dataset['last_modified'],
                'crs' => $dataset['crs'],
                'province_counts' => $provinceCounts,
            ],
        ])->save();
    }
}
