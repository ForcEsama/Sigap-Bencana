<?php

namespace App\Console\Commands;

use App\Services\InaRiskLayerProxy;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('inarisk:warm-cache {--layer= : Hanya hangatkan satu kunci layer}')]
#[Description('Warm InaRISK layer cache while the upstream GIS is healthy')]
class WarmInaRiskLayerCache extends Command
{
    public function handle(InaRiskLayerProxy $proxy): int
    {
        $layers = $this->selectedLayers();

        if ($layers === []) {
            $this->error('Kunci layer InaRISK tidak dikenal. Gunakan kunci dari config/risk_map.php.');

            return self::FAILURE;
        }

        $warmed = 0;
        $stale = 0;
        $unavailable = 0;

        foreach ($layers as $layerKey => $layerConfig) {
            $label = is_string($layerConfig['label'] ?? null) ? $layerConfig['label'] : $layerKey;
            $failedResources = [];
            $staleResources = [];

            $results = [
                'metadata' => $proxy->metadata($layerKey),
                'legenda' => $proxy->legend($layerKey),
                'raster' => $proxy->raster($layerKey, $this->warmupRasterQuery()),
            ];

            foreach ($results as $resource => $result) {
                if ($result['body'] === null) {
                    $failedResources[] = $resource;
                    $unavailable++;

                    continue;
                }

                $warmed++;

                if ($result['cache'] === 'stale') {
                    $staleResources[] = $resource;
                    $stale++;
                }
            }

            if ($failedResources !== []) {
                $this->warn($label.': '.implode(', ', $failedResources).' belum tersedia dari server GIS; cache lama tetap dipakai.');
            }

            if ($staleResources !== []) {
                $this->warn($label.': '.implode(', ', $staleResources).' memakai cache terakhir karena server GIS belum merespons.');
            }
        }

        $this->info(sprintf(
            'Cache InaRISK: %d sumber tersedia (%d dari cache lama), %d sumber belum tersedia dari %d layer.',
            $warmed,
            $stale,
            $unavailable,
            count($layers),
        ));

        return self::SUCCESS;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function selectedLayers(): array
    {
        $layers = array_merge(
            (array) config('risk_map.hazard_layers', []),
            (array) config('risk_map.vulnerability_layers', []),
        );

        $only = $this->option('layer');

        if (! is_string($only) || $only === '') {
            return $layers;
        }

        return is_array($layers[$only] ?? null) ? [$only => $layers[$only]] : [];
    }

    /**
     * @return array<string, string>
     */
    private function warmupRasterQuery(): array
    {
        $warmup = config('risk_map.raster_proxy.warmup');
        $warmup = is_array($warmup) ? $warmup : [];

        return [
            'bbox' => (string) ($warmup['bbox'] ?? '10575007,-1223772,15694711,668792'),
            'bboxSR' => '3857',
            'imageSR' => '3857',
            'size' => (string) ($warmup['size'] ?? '800,600'),
            'format' => 'png32',
            'transparent' => 'true',
            'f' => 'image',
        ];
    }
}
