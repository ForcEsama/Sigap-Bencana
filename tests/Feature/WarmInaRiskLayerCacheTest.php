<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class WarmInaRiskLayerCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'logging.default' => 'null',
            'cache.default' => 'array',
            'risk_map.raster_proxy.cache_store' => 'array',
            'risk_map.raster_proxy.attempts' => 1,
            'risk_map.raster_proxy.retry_delay_ms' => 0,
            'risk_map.raster_proxy.failure_cooldown_seconds' => 0,
        ]);

        Http::preventStrayRequests();
        Cache::store('array')->flush();
    }

    public function test_command_warms_metadata_legend_and_raster_for_every_layer(): void
    {
        $upstreamHealthy = true;
        $this->fakeUpstream($upstreamHealthy);

        $this->artisan('inarisk:warm-cache')
            ->expectsOutputToContain('72 sumber tersedia (0 dari cache lama), 0 sumber belum tersedia dari 24 layer.')
            ->assertSuccessful();

        Http::assertSentCount(72);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/exportImage')
            && str_contains($request->url(), 'bbox=10575007%2C-1223772%2C15694711%2C668792')
            && str_contains($request->url(), 'f=image'));
    }

    public function test_command_reports_stale_cache_when_upstream_fails_after_a_successful_warm(): void
    {
        $upstreamHealthy = true;
        $this->fakeUpstream($upstreamHealthy);
        $this->artisan('inarisk:warm-cache')->assertSuccessful();

        $this->travel(2)->days();
        $upstreamHealthy = false;

        $this->artisan('inarisk:warm-cache')
            ->expectsOutputToContain('72 sumber tersedia (72 dari cache lama), 0 sumber belum tersedia dari 24 layer.')
            ->expectsOutputToContain('memakai cache terakhir karena server GIS belum merespons.')
            ->assertSuccessful();

        Http::assertSentCount(144);
    }

    public function test_command_does_not_fail_the_schedule_when_no_cached_copy_exists(): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => Http::response('error code: 521', 521, ['Content-Type' => 'text/plain']),
        ]);

        $this->artisan('inarisk:warm-cache')
            ->expectsOutputToContain('0 sumber tersedia (0 dari cache lama), 72 sumber belum tersedia dari 24 layer.')
            ->assertSuccessful();

        Http::assertSentCount(72);
    }

    public function test_command_rejects_an_unknown_layer_without_contacting_upstream(): void
    {
        $this->artisan('inarisk:warm-cache --layer=unknown_layer')
            ->expectsOutputToContain('Kunci layer InaRISK tidak dikenal.')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_warmup_is_scheduled_twice_an_hour(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $event = collect(Schedule::events())->first(
            fn (Event $scheduledEvent): bool => str_contains((string) $scheduledEvent->command, 'inarisk:warm-cache'),
        );

        $this->assertNotNull($event);
        $this->assertSame('*/30 * * * *', $event->expression);
    }

    private function fakeUpstream(bool &$upstreamHealthy): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => function (ClientRequest $request) use (&$upstreamHealthy) {
                if (! $upstreamHealthy) {
                    return Http::response('error code: 521', 521, ['Content-Type' => 'text/plain']);
                }

                if (str_contains($request->url(), '/exportImage')) {
                    return Http::response('PNG-DATA', 200, ['Content-Type' => 'image/png']);
                }

                if (str_contains($request->url(), '/legend')) {
                    return Http::response([
                        'layers' => [['legend' => []]],
                    ], 200, ['Content-Type' => 'application/json']);
                }

                return Http::response([
                    'currentVersion' => 10.81,
                    'fullExtent' => ['spatialReference' => ['wkid' => 3395]],
                ], 200, ['Content-Type' => 'application/json']);
            },
        ]);
    }
}
