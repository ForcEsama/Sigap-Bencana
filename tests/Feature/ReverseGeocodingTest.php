<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReverseGeocodingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_reverse_geocoding_prefers_a_named_place_over_the_street_address(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'name' => 'Masjid Raya Sumatera Barat',
                'category' => 'amenity',
                'type' => 'place_of_worship',
                'display_name' => 'Masjid Raya Sumatera Barat, Jalan Khatib Sulaiman, Padang, Sumatera Barat, Indonesia',
                'address' => [
                    'road' => 'Jalan Khatib Sulaiman',
                    'suburb' => 'Lolong Belanti',
                    'city' => 'Padang',
                    'state' => 'Sumatera Barat',
                ],
            ]),
        ]);

        $this->getJson('/api/v1/geocode/reverse?latitude=-0.9145&longitude=100.3555')
            ->assertOk()
            ->assertJsonPath('data.label', 'Masjid Raya Sumatera Barat')
            ->assertJsonPath('data.place_name', 'Masjid Raya Sumatera Barat')
            ->assertJsonPath('data.detail', 'Jalan Khatib Sulaiman, Lolong Belanti, Padang, Sumatera Barat')
            ->assertJsonPath('data.source', 'OpenStreetMap');
    }

    public function test_reverse_geocoding_falls_back_to_the_street_name_without_a_place_name(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'name' => 'Jalan Jenderal Sudirman',
                'category' => 'highway',
                'type' => 'primary',
                'display_name' => 'Jalan Jenderal Sudirman, Padang, Sumatera Barat, Indonesia',
                'address' => [
                    'road' => 'Jalan Jenderal Sudirman',
                    'village' => 'Padang Pasir',
                    'city' => 'Padang',
                    'state' => 'Sumatera Barat',
                ],
            ]),
        ]);

        $this->getJson('/api/v1/geocode/reverse?latitude=-0.9475&longitude=100.3615')
            ->assertOk()
            ->assertJsonPath('data.label', 'Jalan Jenderal Sudirman')
            ->assertJsonPath('data.place_name', null)
            ->assertJsonPath('data.detail', 'Padang Pasir, Padang, Sumatera Barat');
    }

    public function test_reverse_geocoding_returns_null_when_the_service_is_unavailable(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response('Service unavailable', 503),
        ]);

        $this->getJson('/api/v1/geocode/reverse?latitude=-0.9145&longitude=100.3555')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_reverse_geocoding_rejects_invalid_coordinates(): void
    {
        Http::fake();

        $this->getJson('/api/v1/geocode/reverse?latitude=120&longitude=200')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        Http::assertNothingSent();
    }

    public function test_reverse_geocoding_caches_repeated_coordinates_and_identifies_the_client(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'name' => 'Masjid Raya Sumatera Barat',
                'category' => 'amenity',
                'type' => 'place_of_worship',
                'address' => ['city' => 'Padang'],
            ]),
        ]);

        $this->getJson('/api/v1/geocode/reverse?latitude=-0.9145&longitude=100.3555')->assertOk();
        $this->getJson('/api/v1/geocode/reverse?latitude=-0.9145&longitude=100.3555')->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/reverse')
            && str_contains((string) ($request->header('User-Agent')[0] ?? ''), 'SIGAP-BENCANA'));
    }
}
