<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;
use Throwable;

/**
 * Meneruskan kajian InaRISK lewat aplikasi dengan cache saat GIS BNPB gagal.
 *
 * Server InaRISK/BNPB sering membalas 520/521/525 atau tidak menjawab sama
 * sekali. Semua permintaan metadata, legenda, dan raster dialihkan lewat
 * layanan ini supaya hasil yang berhasil dimuat disimpan di cache aplikasi
 * dan tetap tersedia saat sumber sedang bermasalah.
 */
class InaRiskLayerProxy
{
    /**
     * Parameter exportImage yang boleh diteruskan ke ArcGIS ImageServer.
     *
     * @var list<string>
     */
    private const RASTER_QUERY_KEYS = [
        'bbox',
        'size',
        'format',
        'transparent',
        'bboxSR',
        'imageSR',
        'f',
        'pixelType',
        'interpolation',
        'compressionQuality',
        'bandIds',
        'noData',
        'noDataInterpretation',
        'renderingRule',
        'mosaicRule',
        'time',
    ];

    /**
     * @return array{body: ?string, content_type: string, cache: string}
     */
    public function metadata(string $layerKey, bool $refresh = false): array
    {
        return $this->fetch($layerKey, 'metadata', ['f' => 'json'], 'json', $refresh);
    }

    /**
     * @return array{body: ?string, content_type: string, cache: string}
     */
    public function legend(string $layerKey, bool $refresh = false): array
    {
        return $this->fetch($layerKey, 'legend', ['f' => 'json'], 'json', $refresh);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{body: ?string, content_type: string, cache: string}
     */
    public function raster(string $layerKey, array $query, bool $refresh = false): array
    {
        return $this->fetch($layerKey, 'exportImage', $this->normalizeRasterQuery($query), 'image', $refresh);
    }

    public function hasLayer(string $layerKey): bool
    {
        return $this->layerConfiguration($layerKey) !== null;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    private function normalizeRasterQuery(array $query): array
    {
        $normalized = [];

        foreach (self::RASTER_QUERY_KEYS as $key) {
            $value = $query[$key] ?? null;

            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }

            if (! is_scalar($value)) {
                continue;
            }

            $value = trim((string) $value);

            if ($value !== '') {
                $normalized[$key] = $value;
            }
        }

        $normalized['f'] = 'image';

        return $normalized;
    }

    /**
     * @param  array<string, string>  $query
     * @return array{body: ?string, content_type: string, cache: string}
     */
    private function fetch(string $layerKey, string $resource, array $query, string $expectedType, bool $refresh): array
    {
        $configuration = (array) config('risk_map.raster_proxy', []);
        $cache = $this->cacheStore($configuration);
        $fallback = ['body' => null, 'content_type' => $this->fallbackContentType($expectedType), 'cache' => 'miss'];
        $layer = $this->layerConfiguration($layerKey);

        if (! is_array($layer) || ! is_string($layer['service_url'] ?? null)) {
            return $fallback;
        }

        $path = $this->upstreamPath($resource);

        if ($path === null) {
            return $fallback;
        }

        $cacheKey = 'sigap:inarisk-proxy:v1:'.$resource.':'.$layerKey.':'.sha1((string) json_encode($query));
        $cooldownKey = $this->cooldownKey($resource, $layerKey);

        if (! $refresh) {
            $fresh = $this->cached($cache, $cacheKey);

            if ($fresh !== null) {
                return $fresh + ['cache' => 'hit'];
            }

            if ($this->isCoolingDown($cache, $cooldownKey)) {
                $stale = $this->cached($cache, $cacheKey.':last');

                return $stale !== null ? $stale + ['cache' => 'stale'] : $fallback;
            }
        }

        $stale = $this->cached($cache, $cacheKey.':last');
        $upstreamUrl = rtrim($layer['service_url'], '/').$path;
        $attempts = max(1, (int) ($configuration['attempts'] ?? 3));
        $retryDelay = max(0, (int) ($configuration['retry_delay_ms'] ?? 300));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = Http::connectTimeout((int) ($configuration['connect_timeout'] ?? 4))
                    ->timeout((int) ($configuration['timeout'] ?? 25))
                    ->accept('*/*')
                    ->get($upstreamUrl, $query);
            } catch (Throwable) {
                $this->waitBeforeRetry($attempt, $attempts, $retryDelay);

                continue;
            }

            $body = $response->body();

            if ($this->isUsable($response, $body, $expectedType)) {
                $record = [
                    'body' => $body,
                    'content_type' => (string) $response->header('Content-Type'),
                ];

                $this->store($cache, $cacheKey, $cooldownKey, $record, $configuration, $expectedType);

                return $record + ['cache' => $refresh ? 'refresh' : 'miss'];
            }

            $this->waitBeforeRetry($attempt, $attempts, $retryDelay);
        }

        $this->startCooldown($cache, $cooldownKey, $configuration);

        return $stale !== null ? $stale + ['cache' => 'stale'] : $fallback;
    }

    private function upstreamPath(string $resource): ?string
    {
        return match ($resource) {
            'metadata' => '',
            'legend' => '/legend',
            'exportImage' => '/exportImage',
            default => null,
        };
    }

    /** @return array<string, mixed>|null */
    private function layerConfiguration(string $layerKey): ?array
    {
        foreach (['layers', 'hazard_layers', 'vulnerability_layers'] as $group) {
            $layer = config('risk_map.'.$group.'.'.$layerKey);

            if (is_array($layer)) {
                return $layer;
            }
        }

        return null;
    }

    private function cacheStore(array $configuration): CacheRepository
    {
        try {
            return Cache::store((string) ($configuration['cache_store'] ?? 'file'));
        } catch (Throwable) {
            return Cache::store('array');
        }
    }

    /**
     * @return array{body: string, content_type: string}|null
     */
    private function cached(CacheRepository $cache, string $key): ?array
    {
        try {
            $value = $cache->get($key);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($value) || ! is_string($value['body'] ?? null) || $value['body'] === '') {
            return null;
        }

        $contentType = $value['content_type'] ?? null;

        return [
            'body' => $value['body'],
            'content_type' => is_string($contentType) && $contentType !== '' ? $contentType : 'application/octet-stream',
        ];
    }

    private function cooldownKey(string $resource, string $layerKey): string
    {
        return 'sigap:inarisk-proxy:v1:cooldown:'.$resource.':'.$layerKey;
    }

    private function isCoolingDown(CacheRepository $cache, string $key): bool
    {
        try {
            return $cache->has($key);
        } catch (Throwable) {
            return false;
        }
    }

    private function startCooldown(CacheRepository $cache, string $key, array $configuration): void
    {
        $seconds = max(0, (int) ($configuration['failure_cooldown_seconds'] ?? 60));

        if ($seconds === 0) {
            return;
        }

        try {
            $cache->put($key, true, now()->addSeconds($seconds));
        } catch (Throwable) {
            // Cooldown hanya mengurangi beban; tanpa itu permintaan tetap berjalan.
        }
    }

    /**
     * @param  array{body: string, content_type: string}  $record
     */
    private function store(CacheRepository $cache, string $key, string $cooldownKey, array $record, array $configuration, string $expectedType): void
    {
        $ttl = $expectedType === 'image'
            ? (int) ($configuration['raster_cache_ttl_seconds'] ?? 3600)
            : (int) ($configuration['cache_ttl_seconds'] ?? 43200);

        try {
            $cache->put($key, $record, now()->addSeconds($ttl));
            $cache->put($key.':last', $record, now()->addDays(7));
            $cache->forget($cooldownKey);
        } catch (Throwable) {
            // Tanpa cache, layer tetap dicoba langsung ke sumber.
        }
    }

    private function isUsable(ClientResponse $response, string $body, string $expectedType): bool
    {
        if (! $response->successful() || $body === '') {
            return false;
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        if ($expectedType === 'image') {
            return str_starts_with($contentType, 'image/');
        }

        if (! str_contains($contentType, 'json')) {
            return false;
        }

        try {
            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return false;
        }

        return is_array($payload) && ! isset($payload['error']);
    }

    private function fallbackContentType(string $expectedType): string
    {
        return $expectedType === 'image' ? 'image/png' : 'application/json';
    }

    private function waitBeforeRetry(int $attempt, int $attempts, int $retryDelay): void
    {
        if ($retryDelay > 0 && $attempt < $attempts) {
            usleep($retryDelay * 1000 * $attempt);
        }
    }
}
