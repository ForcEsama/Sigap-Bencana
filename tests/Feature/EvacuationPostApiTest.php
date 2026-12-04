<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvacuationPostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_empty_public_evacuation_lists_when_no_verified_posts_exist(): void
    {
        $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('planning_candidates', []);
    }

    public function test_authenticated_user_receives_evacuation_posts_with_map_and_detail_fields(): void
    {
        $user = User::factory()->create();
        $post = EvacuationPost::query()->create([
            'name' => 'Posko A',
            'description' => 'Gedung serbaguna.',
            'address' => 'Padang Utara',
            'latitude' => -0.896402,
            'longitude' => 100.355539,
            'capacity' => 120,
            'current_occupancy' => 25,
            'facilities' => 'Toilet, air bersih',
            'contact_person' => 'Petugas Posko',
            'contact_phone' => '0751000000',
            'status' => 'available',
        ]);
        $post->metadata()->create([
            'district_code' => '1371',
            'district_name' => 'KOTA PADANG',
            'province_name' => 'SUMATERA BARAT',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
            'source_page' => '1',
        ]);
        $this->attachVerifiedCandidate($post);
        $token = $user->createToken('evacuation-post-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonPath('data.0.id', $post->id)
            ->assertJsonPath('data.0.name', 'Posko A')
            ->assertJsonPath('data.0.category', null)
            ->assertJsonPath('data.0.latitude', -0.896402)
            ->assertJsonPath('data.0.longitude', 100.355539)
            ->assertJsonPath('data.0.has_valid_coordinates', true)
            ->assertJsonPath('data.0.capacity', 120)
            ->assertJsonPath('data.0.current_occupancy', 25)
            ->assertJsonPath('data.0.status', 'available')
            ->assertJsonPath('data.0.administrative_area.district_code', '1371')
            ->assertJsonPath('data.0.administrative_area.district_name', 'KOTA PADANG')
            ->assertJsonPath('data.0.source.name', 'Peta jalur evakuasi Kota Padang')
            ->assertJsonPath('data.0.source.document', 'Tabel Identifikasi Kota Padang');
    }

    public function test_unverified_planning_candidates_are_not_returned_as_public_locations(): void
    {
        $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('planning_candidates', []);
    }

    private function attachVerifiedCandidate(EvacuationPost $post): void
    {
        $source = ExternalDataSource::query()->create([
            'name' => 'Sumber resmi uji',
            'slug' => 'sumber-resmi-api-uji',
            'source_type' => 'manual',
            'is_active' => true,
        ]);

        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'evacuation_post_id' => $post->id,
            'record_key' => 'record-api-uji',
            'name' => $post->name,
            'address' => $post->address,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
            'verification_status' => 'verified',
        ]);
    }
}
