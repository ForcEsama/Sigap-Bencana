<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\NewsEducationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsEducationController extends Controller
{
    public function __construct(private readonly NewsEducationService $content) {}

    public function index(Request $request): View
    {
        $validated = $request->validate(['category' => ['nullable', 'in:all,news,education,safety,infographic']]);
        $category = $validated['category'] ?? 'all';
        $all = $this->content->items();
        $items = array_values(array_filter($all, static fn (array $item): bool => $category === 'all' || $item['category_key'] === $category));

        return view('news-education.index', [
            'items' => $items,
            'category' => $category,
            'categories' => NewsEducationService::CATEGORIES,
            'feedsStale' => $this->content->hasStaleSource(),
            'staleFetchedAt' => $this->content->staleFetchedAt(),
            'feedsUnavailable' => $all === [] && $this->content->sourcesUnavailable(),
        ]);
    }

    public function show(string $source, string $item): View
    {
        $allItems = $this->content->items();

        if ($source === 'local') {
            $news = News::query()
                ->where('slug', $item)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->firstOrFail();
            $article = $this->content->localItem($news);
            abort_if($article === null, 404);
        } else {
            $article = $this->findArticleInList($allItems, $source, $item);
            abort_if($article === null, 404);
        }

        $relatedArticles = $this->relatedArticles($allItems, $article);
        $readingMinutes = $this->estimateReadingMinutes($article);

        return view('news-education.show', [
            'article' => $article,
            'relatedArticles' => $relatedArticles,
            'readingMinutes' => $readingMinutes,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    private function findArticleInList(array $items, string $source, string $id): ?array
    {
        if (! in_array($source, ['bnpb', 'bmkg'], true) || ! preg_match('/^[a-f0-9]{64}$/', $id)) {
            return null;
        }

        foreach ($items as $entry) {
            if (($entry['source_type'] ?? null) === $source && hash_equals((string) ($entry['id'] ?? ''), $id)) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $current
     * @return array<int, array<string, mixed>>
     */
    private function relatedArticles(array $items, array $current, int $limit = 4): array
    {
        $candidates = array_values(array_filter(
            $items,
            static fn (array $entry): bool => ! (
                ($entry['source_type'] ?? null) === ($current['source_type'] ?? null)
                && (string) ($entry['id'] ?? '') === (string) ($current['id'] ?? '')
            ),
        ));

        usort($candidates, static function (array $a, array $b) use ($current): int {
            $aSame = ($a['category_key'] ?? null) === ($current['category_key'] ?? null) ? 1 : 0;
            $bSame = ($b['category_key'] ?? null) === ($current['category_key'] ?? null) ? 1 : 0;

            if ($aSame !== $bSame) {
                return $bSame <=> $aSame;
            }

            return strcmp((string) ($b['published_at'] ?? ''), (string) ($a['published_at'] ?? ''));
        });

        return array_slice($candidates, 0, $limit);
    }

    /**
     * @param  array<string, mixed>  $article
     */
    private function estimateReadingMinutes(array $article): int
    {
        $plainText = trim(strip_tags(
            (string) ($article['title'] ?? '').' '
            .(string) ($article['summary'] ?? '').' '
            .(string) ($article['content'] ?? '')
        ));

        $wordCount = $plainText === '' ? 0 : count(preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($wordCount / 200));
    }
}
