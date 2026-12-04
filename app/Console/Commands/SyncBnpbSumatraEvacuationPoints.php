<?php

namespace App\Console\Commands;

use App\Services\BnpbArcGisCandidateSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('evacuation:sync-bnpb-sumatra-points {--apply : Persist pending-review candidates and write a sync run audit} {--batch-size=200 : Number of ArcGIS features fetched per request (1-1000)} {--bbox= : Optional WGS84 bounding box west,south,east,north}')]
#[Description('Preview or collect BNPB Sumatra evacuation-point features as review candidates')]
class SyncBnpbSumatraEvacuationPoints extends Command
{
    public function handle(BnpbArcGisCandidateSyncService $service): int
    {
        try {
            $batchSize = filter_var($this->option('batch-size'), FILTER_VALIDATE_INT);
            if ($batchSize === false) {
                throw new RuntimeException('Ukuran batch harus berupa bilangan bulat.');
            }

            $boundingBox = $this->parseBoundingBox($this->option('bbox'));
            $summary = $this->option('apply')
                ? $service->applySumatra($batchSize, $boundingBox)
                : $service->previewSumatra($batchSize, $boundingBox);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('apply')) {
            $this->warn('PREVIEW SAJA — tidak ada data database yang ditulis. --apply memerlukan persetujuan operasional terpisah.');
        }

        $this->table(['Ringkasan', 'Nilai'], collect($summary)
            ->map(fn (mixed $value, string $key): array => [
                $key,
                is_scalar($value) || $value === null
                    ? ($value ?? '—')
                    : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ])
            ->values()
            ->all());

        return ($summary['status'] ?? null) === 'partial' ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{west: float, south: float, east: float, north: float}|null */
    private function parseBoundingBox(?string $value): ?array
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $coordinates = array_map('trim', explode(',', $value));
        if (count($coordinates) !== 4 || count(array_filter($coordinates, 'is_numeric')) !== 4) {
            throw new RuntimeException('Bounding box harus berisi empat angka: west,south,east,north.');
        }

        [$west, $south, $east, $north] = array_map('floatval', $coordinates);
        if ($west < -180 || $east > 180 || $south < -90 || $north > 90 || $west >= $east || $south >= $north) {
            throw new RuntimeException('Rentang bounding box tidak valid untuk koordinat WGS84.');
        }

        return compact('west', 'south', 'east', 'north');
    }
}
