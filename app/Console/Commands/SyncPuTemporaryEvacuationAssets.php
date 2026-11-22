<?php

namespace App\Console\Commands;

use App\Services\PuTemporaryEvacuationCandidateSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('evacuation:sync-pu-tea-assets {--apply : Persist review-only candidates and a sync audit run}')]
#[Description('Preview or collect official PU TEA infrastructure records as evacuation review candidates')]
class SyncPuTemporaryEvacuationAssets extends Command
{
    public function handle(PuTemporaryEvacuationCandidateSyncService $service): int
    {
        try {
            $summary = $this->option('apply') ? $service->apply() : $service->preview();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('apply')) {
            $this->warn('PREVIEW SAJA — tidak ada data database yang ditulis. --apply memerlukan persetujuan operasional terpisah.');
        }

        $counts = $summary;
        unset($counts['province_counts']);
        $this->table(['Ringkasan', 'Nilai'], collect($counts)
            ->map(fn (mixed $value, string $key): array => [$key, is_scalar($value) || $value === null ? ($value ?? '—') : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)])
            ->values()
            ->all());
        $this->table(['Provinsi dari field sumber', 'Jumlah'], collect($summary['province_counts'] ?? [])
            ->map(fn (int $count, string $province): array => [$province, $count])
            ->values()
            ->all());

        return ($summary['status'] ?? null) === 'partial' ? self::FAILURE : self::SUCCESS;
    }
}
