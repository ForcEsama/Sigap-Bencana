<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InaRiskLayerProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'logging.default' => 'null',
            'cache.default' => 'array',
            'risk_map.raster_proxy.cache_store' => 'array',
            'risk_map.raster_proxy.attempts' => 2,
            'risk_map.raster_proxy.retry_delay_ms' => 0,
            'risk_map.raster_proxy.failure_cooldown_seconds' => 60,
        ]);

        Http::preventStrayRequests();
        Cache::store('array')->flush();
    }

    public function test_metadata_endpoint_returns_upstream_json_and_reuses_the_cached_copy(): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => Http::response([
                'currentVersion' => 10.81,
                'fullExtent' => ['spatialReference' => ['wkid' => 3395]],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $first = $this->getJson(route('api.v1.map.risk-layers.metadata', 'banjir'));
        $second = $this->getJson(route('api.v1.map.risk-layers.metadata', 'banjir'));

        $first->assertOk()
            ->assertJsonPath('currentVersion', 10.81)
            ->assertHeader('X-InaRisk-Cache', 'miss');
        $second->assertOk()
            ->assertJsonPath('currentVersion', 10.81)
            ->assertHeader('X-InaRisk-Cache', 'hit');
        Http::assertSentCount(1);
    }

    public function test_legend_endpoint_returns_the_official_legend_through_the_proxy(): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => Http::response([
                'layers' => [
                    ['legend' => [['label' => 'Rendah', 'imageData' => 'abc', 'contentType' => 'image/png']]],
                ],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $this->getJson(route('api.v1.map.risk-layers.legend', 'banjir'))
            ->assertOk()
            ->assertJsonPath('layers.0.legend.0.label', 'Rendah')
            ->assertHeader('X-InaRisk-Cache', 'miss');
    }

    public function test_raster_endpoint_forwards_only_arcgis_export_parameters(): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => Http::response('PNG-DATA', 200, ['Content-Type' => 'image/png']),
        ]);

        $response = $this->call('GET', route('api.v1.map.risk-layers.export-image', 'banjir'), [
            'bbox' => '10575007,-1223772,15694711,668792',
            'size' => '600,400',
            'format' => 'png32',
            'transparent' => 'true',
            'bboxSR' => '3857',
            'imageSR' => '3857',
            'f' => 'image',
            'unexpected' => 'must-not-be-forwarded',
        ]);

        $response->assertOk()
            ->assertSee('PNG-DATA')
            ->assertHeader('Content-Type', 'image/png');

        Http::assertSent(fn (ClientRequest $request): bool => str_starts_with(
            $request->url(),
            config('risk_map.layers.banjir.service_url').'/exportImage',
        )
            && str_contains($request->url(), 'bbox=10575007')
            && str_contains($request->url(), 'f=image')
            && ! str_contains($request->url(), 'unexpected'));
    }

    public function test_raster_endpoint_reuses_the_last_good_image_when_upstream_returns_521(): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => Http::sequence()
                ->push('PNG-FIRST', 200, ['Content-Type' => 'image/png'])
                ->pushStatus(521, ['Content-Type' => 'text/plain'])
                ->pushStatus(521, ['Content-Type' => 'text/plain']),
        ]);

        $parameters = [
            'bbox' => '10575007,-1223772,15694711,668792',
            'size' => '600,400',
            'f' => 'image',
        ];
        $url = route('api.v1.map.risk-layers.export-image', 'banjir');

        $this->call('GET', $url, $parameters)
            ->assertOk()
            ->assertSee('PNG-FIRST')
            ->assertHeader('X-InaRisk-Cache', 'miss');

        $this->call('GET', $url, [...$parameters, 'refresh' => '1'])
            ->assertOk()
            ->assertSee('PNG-FIRST')
            ->assertHeader('X-InaRisk-Cache', 'stale');

        Http::assertSentCount(3);
    }

    public function test_raster_endpoint_recovers_on_demand_after_connection_failures(): void
    {
        Http::fake([
            'gis.bnpb.go.id/*' => Http::sequence()
                ->pushFailedConnection()
                ->pushFailedConnection()
                ->push('PNG-RECOVERED', 200, ['Content-Type' => 'image/png']),
        ]);

        $url = route('api.v1.map.risk-layers.export-image', 'banjir');
        $parameters = ['bbox' => '95,-11,141,6', 'size' => '600,400', 'f' => 'image'];

        $this->call('GET', $url, $parameters)
            ->assertServiceUnavailable()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeader('X-InaRisk-Cache', 'miss');

        $this->call('GET', $url, [...$parameters, 'refresh' => '1'])
            ->assertOk()
            ->assertSee('PNG-RECOVERED')
            ->assertHeader('X-InaRisk-Cache', 'refresh');

        Http::assertSentCount(3);
    }

    public function test_unknown_layer_returns_404_without_contacting_upstream(): void
    {
        $this->getJson(route('api.v1.map.risk-layers.metadata', 'unknown_layer'))
            ->assertNotFound();

        Http::assertNothingSent();
    }
}
