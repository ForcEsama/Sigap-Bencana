<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/** Feed cache explicitly uses files, never the application's database cache store. */
class ExternalFeedCache
{
    public function remember(
        string $key,
        int $ttlSeconds,
        Closure $loader,
        int $failureCooldownSeconds = 60,
    ): array {
        $cache = Cache::store('file');
        $freshKey = 'sigap:feed:fresh:'.$key;
        $lastKey = 'sigap:feed:last-success:'.$key;
        $failureKey = 'sigap:feed:last-failure:'.$key;
        try {
            $fresh = $this->get($cache, $freshKey);
            if (is_array($fresh)) {
                return $fresh;
            }
            $failure = $this->get($cache, $failureKey);
            if (is_array($failure)) {
                return $this->fallback($this->get($cache, $lastKey), $failure['message']);
            }

            return $this->loadAndStore($cache, $freshKey, $lastKey, $failureKey, $ttlSeconds, $loader);
        } catch (Throwable $exception) {
            return $this->recordFailure($cache, $key, $lastKey, $failureKey, $failureCooldownSeconds, $exception);
        }
    }

    public function rememberStaleWhileRevalidate(
        string $key,
        int $ttlSeconds,
        Closure $coldLoader,
        Closure $backgroundLoader,
        int $failureCooldownSeconds = 60,
        int $refreshLockSeconds = 120,
    ): array {
        $cache = Cache::store('file');
        $freshKey = 'sigap:feed:fresh:'.$key;
        $lastKey = 'sigap:feed:last-success:'.$key;
        $failureKey = 'sigap:feed:last-failure:'.$key;
        $lockKey = 'sigap:feed:refresh-lock:'.$key;

        try {
            $fresh = $this->get($cache, $freshKey);
            if (is_array($fresh)) {
                return $fresh;
            }

            $failure = $this->get($cache, $failureKey);
            if (is_array($failure)) {
                return $this->fallback($this->get($cache, $lastKey), $failure['message']);
            }

            $last = $this->get($cache, $lastKey);
            if (is_array($last)) {
                defer(function () use ($cache, $key, $freshKey, $lastKey, $failureKey, $lockKey, $ttlSeconds, $backgroundLoader, $failureCooldownSeconds, $refreshLockSeconds): void {
                    $lock = $cache->lock($lockKey, $refreshLockSeconds);
                    if (! $lock->get()) {
                        return;
                    }

                    try {
                        $this->loadAndStore($cache, $freshKey, $lastKey, $failureKey, $ttlSeconds, $backgroundLoader);
                    } catch (Throwable $exception) {
                        $this->recordFailure($cache, $key, $lastKey, $failureKey, $failureCooldownSeconds, $exception);
                    } finally {
                        $lock->release();
                    }
                });

                return $last;
            }

            return $this->loadAndStore($cache, $freshKey, $lastKey, $failureKey, $ttlSeconds, $coldLoader);
        } catch (Throwable $exception) {
            return $this->recordFailure($cache, $key, $lastKey, $failureKey, $failureCooldownSeconds, $exception);
        }
    }

    public function refresh(
        string $key,
        int $ttlSeconds,
        Closure $loader,
        int $failureCooldownSeconds = 60,
    ): array {
        $cache = Cache::store('file');
        $freshKey = 'sigap:feed:fresh:'.$key;
        $lastKey = 'sigap:feed:last-success:'.$key;
        $failureKey = 'sigap:feed:last-failure:'.$key;

        try {
            return $this->loadAndStore($cache, $freshKey, $lastKey, $failureKey, $ttlSeconds, $loader);
        } catch (Throwable $exception) {
            return $this->recordFailure($cache, $key, $lastKey, $failureKey, $failureCooldownSeconds, $exception);
        }
    }

    private function loadAndStore(
        mixed $cache,
        string $freshKey,
        string $lastKey,
        string $failureKey,
        int $ttlSeconds,
        Closure $loader,
    ): array {
        $result = $loader();
        if (! is_array($result) || ! in_array($result['status'] ?? null, ['available', 'partial'], true)) {
            throw new \UnexpectedValueException('Format sumber tidak valid.');
        }
        $result['fetched_at'] = now()->toIso8601String();
        $this->put($cache, $lastKey, $result, now()->addDays(7));
        $this->put($cache, $freshKey, $result, now()->addSeconds($ttlSeconds));
        $this->forget($cache, $failureKey);

        return $result;
    }

    private function recordFailure(
        mixed $cache,
        string $key,
        string $lastKey,
        string $failureKey,
        int $failureCooldownSeconds,
        Throwable $exception,
    ): array {
        $message = 'Sumber tidak dapat diperbarui saat ini.';
        Log::warning('External feed refresh failed.', [
            'feed_key' => $key,
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
        $this->put(
            $cache,
            $failureKey,
            ['message' => $message],
            now()->addSeconds($failureCooldownSeconds),
        );

        return $this->fallback($this->get($cache, $lastKey), $message);
    }

    private function get(mixed $cache, string $key): mixed
    {
        try {
            return $cache->get($key);
        } catch (Throwable) {
            return null;
        }
    }

    private function put(mixed $cache, string $key, mixed $value, mixed $expiration): void
    {
        try {
            $cache->put($key, $value, $expiration);
        } catch (Throwable) { /* feed still works without cache */
        }
    }

    private function forget(mixed $cache, string $key): void
    {
        try {
            $cache->forget($key);
        } catch (Throwable) { /* cache cleanup is best-effort */
        }
    }

    private function fallback(mixed $last, string $message): array
    {
        if (is_array($last)) {
            $last['status'] = 'stale';
            $last['message'] = $message;

            return $last;
        }

        return ['status' => 'unavailable', 'items' => [], 'fetched_at' => null, 'message' => $message];
    }
}
