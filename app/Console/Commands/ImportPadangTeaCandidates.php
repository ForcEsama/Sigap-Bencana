<?php

namespace App\Console\Commands;

use App\Services\PadangTeaCsvCandidateImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('evacuation:import-padang-tea {--draft= : Path to the planning draft CSV} {--coordinates= : Path to the preliminary coordinates CSV} {--apply : Persist pending-review candidates; omitted means preview only}')]
#[Description('Preview or import Padang TEA planning CSV rows as review-only candidates')]
class ImportPadangTeaCandidates extends Command
{
    public function handle(PadangTeaCsvCandidateImporter $importer): int
    {
        $draftPath = $this->option('draft') ?: base_path('docs/EVACUATION_PADANG_PDF_DRAFT.csv');
        $coordinatesPath = $this->option('coordinates') ?: base_path('docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv');

        try {
            if ($this->option('apply')) {
                $result = $importer->import($draftPath, $coordinatesPath);
                $this->info('Impor selesai; kandidat tetap pending_review dan tidak ada evacuation_posts yang dibuat.');
            } else {
                $result = $importer->preview($draftPath, $coordinatesPath);
                $this->warn('PREVIEW SAJA — tidak ada data database yang ditulis. Gunakan --apply hanya setelah persetujuan operasional.');
            }
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Ringkasan', 'Nilai'], [
            ['Draft SHA-256', $result['draft_sha256']],
            ['Coordinates SHA-256', $result['coordinates_sha256']],
            ['Combined SHA-256', $result['combined_sha256']],
            ['Lokasi valid', $this->option('apply') ? $result['created'] + $result['revised'] + $result['unchanged'] : $result['locations']],
            ['Perkiraan kandidat baru', $result['created'] ?? $result['planned_created'] ?? '—'],
            ['Perkiraan versi/revisi baru', $result['revised'] ?? $result['planned_revised'] ?? '—'],
            ['Impor identik (tanpa perubahan)', $result['unchanged'] ?? '—'],
            ['Konflik', count($result['conflicts'] ?? [])],
            ['Kode draft duplikat', implode(', ', $result['duplicate_draft_codes']) ?: '—'],
            ['Kode koordinat duplikat', implode(', ', $result['duplicate_coordinate_codes']) ?: '—'],
            ['Kode koordinat yatim', implode(', ', $result['orphan_coordinate_codes']) ?: '—'],
            ['Baris malformed', count($result['malformed_rows'])],
        ]);

        foreach ($result['conflicts'] ?? [] as $conflict) {
            $this->line('Konflik '.$conflict['location_code'].': '.$conflict['reason']);
        }

        return self::SUCCESS;
    }
}
