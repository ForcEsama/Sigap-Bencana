<?php

namespace Tests\Unit;

use App\Services\AdministrativeLocationResolver;
use App\Services\IrbiDistrictMapService;
use Mockery;
use Tests\TestCase;

class AdministrativeLocationResolverTest extends TestCase
{
    public function test_point_inside_polygon_returns_administrative_area_and_irbi_without_calling_it_point_risk(): void
    {
        $resolver = $this->resolver($this->featureCollection([
            $this->feature('1234', 'TEST CITY', 'TEST PROVINCE', [
                'type' => 'Polygon',
                'coordinates' => [[[100, -1], [102, -1], [102, 1], [100, 1], [100, -1]]],
            ], $this->irbiIndex(123.4, 'sedang'),
            ),
        ]));

        $result = $resolver->resolve(0, 101);

        self::assertSame('matched', $result['status']);
        self::assertSame(['code' => '1234', 'name' => 'TEST CITY'], $result['district']);
        self::assertSame(['name' => 'TEST PROVINCE'], $result['province']);
        self::assertSame('inside', $result['boundary_match']);
        self::assertSame(123.4, $result['irbi']['multi_hazard']['score']);
        self::assertSame('sedang', $result['irbi']['multi_hazard']['risk_class']);
        self::assertStringContainsString('bukan tingkat risiko pada koordinat individual', $result['interpretation']);
    }

    public function test_polygon_hole_is_not_returned_as_an_administrative_match(): void
    {
        $resolver = $this->resolver($this->featureCollection([
            $this->feature('1234', 'TEST CITY', 'TEST PROVINCE', [
                'type' => 'Polygon',
                'coordinates' => [
                    [[100, -1], [104, -1], [104, 3], [100, 3], [100, -1]],
                    [[101, 0], [103, 0], [103, 2], [101, 2], [101, 0]],
                ],
            ], $this->irbiIndex(123.4, 'sedang')),
        ]));

        $result = $resolver->resolve(1, 102);

        self::assertSame('not_found', $result['status']);
    }

    public function test_multipolygon_finds_a_point_in_a_disjoint_component(): void
    {
        $resolver = $this->resolver($this->featureCollection([
            $this->feature('1234', 'ISLAND DISTRICT', 'TEST PROVINCE', [
                'type' => 'MultiPolygon',
                'coordinates' => [
                    [[[100, -1], [101, -1], [101, 0], [100, 0], [100, -1]]],
                    [[[110, -1], [111, -1], [111, 0], [110, 0], [110, -1]]],
                ],
            ], $this->irbiIndex(null, null)),
        ]));

        $result = $resolver->resolve(-0.5, 110.5);

        self::assertSame('matched', $result['status']);
        self::assertSame('ISLAND DISTRICT', $result['district']['name']);
        self::assertNull($result['irbi']['multi_hazard']['score']);
        self::assertNull($result['irbi']['multi_hazard']['risk_class']);
    }

    public function test_point_outside_available_polygons_is_not_declared_safe(): void
    {
        $resolver = $this->resolver($this->featureCollection([
            $this->feature('1234', 'TEST CITY', 'TEST PROVINCE', [
                'type' => 'Polygon',
                'coordinates' => [[[100, -1], [102, -1], [102, 1], [100, 1], [100, -1]]],
            ], $this->irbiIndex(123.4, 'sedang')),
        ]));

        $result = $resolver->resolve(20, 120);

        self::assertSame('not_found', $result['status']);
        self::assertStringContainsString('bukan pernyataan bahwa lokasi aman', $result['message']);
    }

    public function test_point_on_multiple_polygon_edges_is_reported_as_ambiguous(): void
    {
        $resolver = $this->resolver($this->featureCollection([
            $this->feature('1001', 'FIRST DISTRICT', 'TEST PROVINCE', [
                'type' => 'Polygon',
                'coordinates' => [[[100, -1], [101, -1], [101, 1], [100, 1], [100, -1]]],
            ], $this->irbiIndex(100, 'rendah')),
            $this->feature('1002', 'SECOND DISTRICT', 'TEST PROVINCE', [
                'type' => 'Polygon',
                'coordinates' => [[[101, -1], [102, -1], [102, 1], [101, 1], [101, -1]]],
            ], $this->irbiIndex(200, 'tinggi')),
        ]));

        $result = $resolver->resolve(0, 101);

        self::assertSame('ambiguous', $result['status']);
        self::assertNull($result['district']);
    }

    public function test_national_snapshot_resolves_known_jakarta_and_padang_coordinates(): void
    {
        $resolver = new AdministrativeLocationResolver(app(IrbiDistrictMapService::class));

        $jakarta = $resolver->resolve(-6.2088, 106.8456);
        $padang = $resolver->resolve(-0.9492, 100.3543);

        self::assertSame('matched', $jakarta['status']);
        self::assertSame('JAKARTA SELATAN', $jakarta['district']['name']);
        self::assertSame('matched', $padang['status']);
        self::assertSame('KOTA PADANG', $padang['district']['name']);
    }

    public function test_coordinate_outside_national_snapshot_has_no_district_or_irbi_score(): void
    {
        $resolver = new AdministrativeLocationResolver(app(IrbiDistrictMapService::class));

        $result = $resolver->resolve(0, 0);

        self::assertSame('not_found', $result['status']);
        self::assertArrayNotHasKey('irbi', $result);
    }

    /** @param array<string, mixed> $collection */
    private function resolver(array $collection): AdministrativeLocationResolver
    {
        $irbiDistrictMap = Mockery::mock(IrbiDistrictMapService::class);
        $irbiDistrictMap->shouldReceive('featureCollection')->once()->with(2025)->andReturn($collection);

        return new AdministrativeLocationResolver($irbiDistrictMap);
    }

    /** @param list<array<string, mixed>> $features
     * @return array<string, mixed>
     */
    private function featureCollection(array $features): array
    {
        return [
            'type' => 'FeatureCollection',
            'meta' => [
                'source' => 'TEST SOURCE',
                'boundary_source_url' => 'https://example.invalid/boundaries',
            ],
            'features' => $features,
        ];
    }

    /** @param array<string, mixed> $geometry
     * @param  array<string, mixed>  $irbi
     * @return array<string, mixed>
     */
    private function feature(string $code, string $district, string $province, array $geometry, array $irbi): array
    {
        return [
            'type' => 'Feature',
            'properties' => [
                'district_code' => $code,
                'district_name' => $district,
                'province_name' => $province,
                'irbi_2025' => $irbi,
            ],
            'geometry' => $geometry,
        ];
    }

    /** @return array<string, mixed> */
    private function irbiIndex(?float $score, ?string $riskClass): array
    {
        return [
            'year' => 2025,
            'source' => 'TEST IRBI',
            'source_url' => 'https://example.invalid/irbi',
            'scores' => [
                'multi_bahaya' => [
                    'score' => $score,
                    'risk_class' => $riskClass,
                ],
                'banjir' => ['score' => null, 'risk_class' => null],
            ],
        ];
    }
}
