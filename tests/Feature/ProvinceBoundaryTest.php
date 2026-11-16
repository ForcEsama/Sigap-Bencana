<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProvinceBoundaryTest extends TestCase
{
    public function test_it_returns_cached_bnpb_province_boundaries_from_the_public_route(): void
    {
        Cache::forget('risk-map.province-boundaries.irbi-2025');
        Http::fake([
            'gis.bnpb.go.id/*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [
                    ['type' => 'Feature', 'properties' => ['WADMPR' => 'ACEH'], 'geometry' => null],
                ],
            ]),
        ]);

        $response = $this->getJson(route('risk-map.provinces'));

        $response->assertOk()
            ->assertJsonPath('features.0.properties.WADMPR', 'ACEH');

        Http::assertSent(function ($request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), config('risk_map.irbi_2025.province_boundary_query_url'))
                && $query['where'] === '1=1'
                && $query['outFields'] === 'WADMPR'
                && $query['returnGeometry'] === 'true'
                && $query['outSR'] === '4326'
                && $query['maxAllowableOffset'] === '0.005'
                && $query['geometryPrecision'] === '5'
                && $query['f'] === 'geojson';
        });

        $this->getJson(route('risk-map.provinces'))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_it_returns_a_clear_unavailable_response_when_bnpb_cannot_be_reached(): void
    {
        Cache::forget('risk-map.province-boundaries.irbi-2025');
        Http::fake(['gis.bnpb.go.id/*' => Http::response(['error' => 'Unavailable'], 503)]);

        $this->getJson(route('risk-map.provinces'))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Layanan batas provinsi InaRISK/BNPB belum dapat dijangkau. Coba muat ulang beberapa saat lagi.');
    }
}
