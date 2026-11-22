<?php

namespace Tests\Unit;

use App\Services\LocationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocationServiceTest extends TestCase
{
    public function test_valid_coordinates_are_normalized_to_floats(): void
    {
        $result = (new LocationService)->validateCoordinates('-6.2', '106.8');

        self::assertSame([
            'valid' => true,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'errors' => [],
        ], $result);
    }

    #[DataProvider('invalidCoordinates')]
    public function test_invalid_coordinates_are_rejected(mixed $latitude, mixed $longitude, array $expectedErrors): void
    {
        $result = (new LocationService)->validateCoordinates($latitude, $longitude);

        self::assertFalse($result['valid']);
        self::assertNull($result['latitude']);
        self::assertNull($result['longitude']);
        self::assertSame($expectedErrors, array_keys($result['errors']));
    }

    public static function invalidCoordinates(): array
    {
        return [
            'empty values' => [null, null, ['latitude', 'longitude']],
            'non numeric values' => ['north', 'east', ['latitude', 'longitude']],
            'nan and infinity' => [NAN, INF, ['latitude', 'longitude']],
            'latitude outside range' => [90.01, 100, ['latitude']],
            'longitude outside range' => [-6, -180.01, ['longitude']],
        ];
    }

    public function test_haversine_distance_is_zero_for_the_same_point(): void
    {
        $distance = (new LocationService)->distanceInKilometers(-6.2, 106.8, -6.2, 106.8);

        self::assertSame(0.0, $distance);
    }

    public function test_haversine_distance_uses_kilometers_for_known_points(): void
    {
        $distance = (new LocationService)->distanceInKilometers(0, 0, 0, 1);

        self::assertEqualsWithDelta(111.195, $distance, 0.01);
    }
}
