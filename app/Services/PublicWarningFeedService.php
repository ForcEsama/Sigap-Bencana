<?php

namespace App\Services;

use App\Http\Resources\EarlyWarningResource;
use App\Models\EarlyWarning;
use App\Models\EarlyWarningSource;
use Illuminate\Support\Carbon;

class PublicWarningFeedService
{
    public function __construct(private readonly BmkgNowcastService $nowcast) {}

    /**
     * Active warnings from the local provenance store plus the official
     * BMKG nowcast feed — the same set the mobile app consumes.
     *
     * @return list<array<string, mixed>>
     */
    public function warnings(): array
    {
        return $this->warningsWithMeta()['items'];
    }

    /**
     * @return array{items: list<array<string, mixed>>, status: string, fetched_at: string|null}
     */
    public function warningsWithMeta(): array
    {
        $databaseWarnings = EarlyWarning::query()
            ->active()
            ->with('sourceMetadata')
            ->orderByDesc(EarlyWarningSource::query()
                ->select('source_published_at')
                ->whereColumn('early_warning_id', 'early_warnings.id'))
            ->orderByDesc('id')
            ->get()
            ->map(fn (EarlyWarning $warning): array => (new EarlyWarningResource($warning))->toArray(request()))
            ->all();

        foreach ($databaseWarnings as &$warning) {
            $warning['kind'] = 'warning';
        }
        unset($warning);

        $warningFeed = $this->nowcast->warnings();
        $officialWarnings = [];
        foreach ($warningFeed['items'] ?? [] as $warning) {
            $sourceUrl = $warning['source_url'] ?? null;
            $expiresAt = $warning['expires'] ?? null;
            if (! is_string($sourceUrl) || ! is_string($expiresAt) || Carbon::parse($expiresAt)->lessThanOrEqualTo(now())) {
                continue;
            }

            $officialWarnings[] = [
                'id' => (int) hexdec(substr(hash('sha256', $sourceUrl), 0, 7)),
                'title' => $warning['title'],
                'disaster_type' => $warning['type'],
                'description' => $warning['summary'] ?? '',
                'severity' => $warning['severity'] ?: 'Tidak tersedia dari sumber',
                'urgency' => $warning['urgency'],
                'affected_area' => $warning['region'] ?: 'Wilayah tidak dicantumkan',
                'source' => $warning['source'],
                'source_url' => $sourceUrl,
                'published_at' => $warning['published_at'],
                'starts_at' => $warning['effective'],
                'expires_at' => $expiresAt,
                'status' => 'published',
                'updated_at' => null,
                'kind' => 'warning',
            ];
        }

        return [
            'items' => [...$databaseWarnings, ...$officialWarnings],
            'status' => $warningFeed['status'] ?? 'unavailable',
            'fetched_at' => $warningFeed['fetched_at'] ?? null,
        ];
    }
}
