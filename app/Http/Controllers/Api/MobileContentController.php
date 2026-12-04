<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\BmkgFeltEarthquakeService;
use App\Services\BnpbWeeklyIncidentService;
use App\Services\NewsEducationService;
use App\Services\PublicWarningFeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileContentController extends Controller
{
    public function __construct(
        private readonly NewsEducationService $newsEducation,
        private readonly PublicWarningFeedService $publicWarnings,
        private readonly BnpbWeeklyIncidentService $bnpbIncidents,
        private readonly BmkgFeltEarthquakeService $bmkgEarthquakes,
    ) {}

    public function news(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['sometimes', 'string', 'in:berita,edukasi'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);
        $category = $filters['category'] ?? null;
        $items = array_values(array_filter($this->newsEducation->items(), static function (array $item) use ($category): bool {
            return match ($category) {
                'berita' => $item['category_key'] === 'news',
                'edukasi' => in_array($item['category_key'], ['education', 'safety', 'infographic'], true),
                default => true,
            };
        }));
        $items = array_slice($items, 0, (int) ($filters['per_page'] ?? 20));

        return response()->json(['data' => array_map($this->articlePayload(...), $items)]);
    }

    public function newsDetail(string $source, string $item): JsonResponse
    {
        if ($source === 'local') {
            $news = News::query()
                ->where('slug', $item)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->firstOrFail();
            $article = $this->newsEducation->localItem($news);
        } else {
            $article = $this->newsEducation->findExternal($source, $item);
        }

        abort_if($article === null, 404);

        return response()->json(['data' => $this->articlePayload($article) + [
            'content' => $article['content'] ?? $article['summary'] ?? '',
        ]]);
    }

    public function warnings(): JsonResponse
    {
        $warningFeed = $this->publicWarnings->warningsWithMeta();
        $warnings = $warningFeed['items'];

        $incidentFeeds = [
            'bnpb_incidents' => $this->bnpbIncidents->incidents(),
            'bmkg_earthquakes' => $this->bmkgEarthquakes->incidents(),
        ];
        $incidents = [];
        foreach ($incidentFeeds as $feed) {
            foreach ($feed['items'] ?? [] as $incident) {
                $incidents[] = [
                    'id' => (int) $incident['id'],
                    'title' => $incident['title'],
                    'disaster_type' => $incident['disaster_type'],
                    'description' => $incident['description'],
                    'severity' => 'Tidak ditetapkan oleh sumber kejadian',
                    'urgency' => null,
                    'affected_area' => $incident['affected_area'],
                    'source' => $incident['source'],
                    'source_url' => $incident['source_url'],
                    'published_at' => $incident['published_at'],
                    'starts_at' => null,
                    'expires_at' => null,
                    'status' => 'reported',
                    'updated_at' => $feed['fetched_at'] ?? null,
                    'kind' => 'incident',
                    'incident_count' => $incident['incident_count'],
                ];
            }
        }

        return response()->json([
            'data' => [...$warnings, ...$incidents],
            'meta' => [
                'sources' => [
                    'bmkg_weather_warnings' => [
                        'status' => $warningFeed['status'] ?? 'unavailable',
                        'fetched_at' => $warningFeed['fetched_at'] ?? null,
                    ],
                    'bnpb_incidents' => $this->feedMetadata($incidentFeeds['bnpb_incidents']),
                    'bmkg_earthquakes' => $this->feedMetadata($incidentFeeds['bmkg_earthquakes']),
                ],
            ],
        ]);
    }

    /** @param array<string, mixed> $article
     * @return array<string, mixed>
     */
    private function articlePayload(array $article): array
    {
        return [
            'id' => (string) $article['id'],
            'slug' => (string) $article['id'],
            'source_type' => $article['source_type'],
            'title' => $article['title'],
            'excerpt' => $article['summary'],
            'image_url' => $article['image_url'],
            'category' => $article['category'],
            'source' => $article['source'],
            'source_url' => $article['source_url'],
            'is_simulation' => (bool) ($article['is_simulation'] ?? false),
            'published_at' => $article['published_at'],
        ];
    }

    /** @param array<string, mixed> $feed
     * @return array{status: string, fetched_at: ?string, records_returned: ?int, records_mapped: ?int}
     */
    private function feedMetadata(array $feed): array
    {
        return [
            'status' => (string) ($feed['status'] ?? 'unavailable'),
            'fetched_at' => $feed['fetched_at'] ?? null,
            'records_returned' => isset($feed['records_returned']) ? (int) $feed['records_returned'] : null,
            'records_mapped' => isset($feed['records_mapped']) ? (int) $feed['records_mapped'] : null,
        ];
    }
}
