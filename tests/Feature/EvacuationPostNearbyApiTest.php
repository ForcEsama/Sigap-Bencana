<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EvacuationPostNearbyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearby_endpoint_orders_operational_places_by_haversine_distance_and_excludes_inactive_places(): void
    {
        $farther = $this->createPost('Farther', -0.85, 100.3555);
        $nearer = $this->createPost('Nearer', -0.89, 100.3555);
        $this->createPost('Inactive', -0.896, 100.3555, 'inactive');
        $this->attachVerifiedCandidate($farther);
        $this->attachVerifiedCandidate($nearer);

        $response = $this->postJson('/api/v1/evacuation-posts/nearby', [
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'radius_km' => 100,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('meta.distance_type', 'straight_line_haversine')
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('data.0.id', $nearer->id)
            ->assertJsonPath('data.1.id', $farther->id)
            ->assertJsonPath('data.0.category', 'Gedung')
            ->assertJsonPath('data.0.distance_km', $response->json('data.0.distance_km'));
        $this->assertGreaterThan(0, $response->json('data.0.distance_km'));
    }

    public function test_nearby_endpoint_returns_an_empty_list_when_no_place_is_in_radius(): void
    {
        $farAway = $this->createPost('Posko jauh', -6.2, 106.8);
        $this->attachVerifiedCandidate($farAway);

        $this->postJson('/api/v1/evacuation-posts/nearby', [
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'radius_km' => 1,
        ])
            ->assertOk()
            ->assertExactJson(['data' => [], 'meta' => [
                'radius_km' => 1,
                'distance_type' => 'straight_line_haversine',
                'count' => 0,
            ]]);
    }

    public function test_nearby_endpoint_rejects_coordinates_outside_indonesia_and_invalid_radius(): void
    {
        $this->postJson('/api/v1/evacuation-posts/nearby', ['latitude' => 45, 'longitude' => 100, 'radius_km' => 25])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('latitude');

        $this->postJson('/api/v1/evacuation-posts/nearby', ['latitude' => -0.8, 'longitude' => 100, 'radius_km' => 500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('radius_km');
    }

    public function test_directions_endpoint_returns_map_ready_route_geometry(): void
    {
        config([
            'services.routing.base_url' => 'https://routing.test',
            'services.routing.provider' => 'OSRM uji',
        ]);
        Http::fake([
            'routing.test/route/v1/driving/*' => Http::response([
                'routes' => [[
                    'distance' => 8500,
                    'duration' => 1200,
                    'geometry' => ['coordinates' => [
                        [100.35, -0.95],
                        [100.36, -0.94],
                        [100.37, -0.93],
                    ]],
                ]],
            ]),
        ]);

        $post = $this->createPost('Posko', -0.89, 100.3555);
        $this->attachVerifiedCandidate($post);

        $this->postJson('/api/v1/evacuation-posts/'.$post->id.'/directions', [
            'latitude' => -0.8964,
            'longitude' => 100.3555,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('distance_km', 8.5)
            ->assertJsonPath('duration_minutes', 20)
            ->assertJsonPath('provider', 'OSRM uji')
            ->assertJsonPath('geometry.0.0', -0.95)
            ->assertJsonPath('geometry.0.1', 100.35)
            ->assertJsonCount(3, 'geometry');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'overview=full')
            && str_contains($request->url(), 'geometries=geojson')
            && str_contains($request->url(), '/route/v1/driving/')
            && str_contains($request->url(), ';'));
    }

    public function test_directions_endpoint_reports_unavailable_when_no_routing_provider_is_configured(): void
    {
        config(['services.routing.base_url' => null]);
        $post = $this->createPost('Posko', -0.89, 100.3555);
        $this->attachVerifiedCandidate($post);

        $this->postJson('/api/v1/evacuation-posts/'.$post->id.'/directions', ['latitude' => -0.8964, 'longitude' => 100.3555])
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('message', 'Penyedia rute jalan belum dikonfigurasi. Jarak terdekat yang tersedia adalah garis lurus.');
    }

    private function createPost(string $name, float $latitude, float $longitude, string $status = 'available'): EvacuationPost
    {
        return EvacuationPost::query()->create([
            'name' => $name,
            'category' => 'Gedung',
            'address' => 'Alamat '.$name,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'status' => $status,
        ]);
    }

    private function attachVerifiedCandidate(EvacuationPost $post): void
    {
        $source = ExternalDataSource::query()->create([
            'name' => 'Sumber uji '.$post->name,
            'slug' => 'sumber-uji-'.strtolower(str_replace(' ', '-', $post->name)),
            'source_type' => 'manual',
            'is_active' => true,
        ]);

        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'evacuation_post_id' => $post->id,
            'record_key' => 'record-'.strtolower(str_replace(' ', '-', $post->name)),
            'name' => $post->name,
            'address' => $post->address,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
            'verification_status' => 'verified',
        ]);
    }
}
