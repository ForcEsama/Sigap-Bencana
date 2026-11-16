<?php

namespace Tests\Feature;

use Tests\TestCase;

class IrbiDistrictMapTest extends TestCase
{
    public function test_national_irbi_snapshot_keeps_all_scores_and_the_correct_belitung_timur_province(): void
    {
        $response = $this->getJson(route('api.v1.map.irbi-districts.index'));

        $response->assertOk();

        $features = $response->json('features');
        $this->assertCount(514, $features);
        $this->assertSame(514, $response->json('meta.score_records'));
        $this->assertSame(514, $response->json('meta.boundary_records'));
        $this->assertSame(514, count(array_filter(
            $features,
            fn (array $feature): bool => $feature['properties']['irbi_2025']['scores']['multi_bahaya']['score'] !== null,
        )));

        $belitungTimurFeatures = array_values(array_filter(
            $features,
            fn (array $feature): bool => $feature['properties']['district_name'] === 'BELITUNG TIMUR',
        ));

        $this->assertCount(1, $belitungTimurFeatures);
        $this->assertSame('KEPULAUAN BANGKA BELITUNG', $belitungTimurFeatures[0]['properties']['province_name']);
        $this->assertSame(112.36, $belitungTimurFeatures[0]['properties']['irbi_2025']['scores']['multi_bahaya']['score']);
        $this->assertNotEmpty($belitungTimurFeatures[0]['geometry']['coordinates']);
    }
}
