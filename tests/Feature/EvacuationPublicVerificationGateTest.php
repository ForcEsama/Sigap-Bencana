<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EvacuationPublicVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_list_only_returns_operational_posts_with_at_least_one_verified_candidate(): void
    {
        $verified = $this->createPost('Verified active');
        $this->attachCandidate($verified, 'verified');

        $pending = $this->createPost('Pending active');
        $this->attachCandidate($pending, 'pending_review');

        $rejected = $this->createPost('Rejected active');
        $this->attachCandidate($rejected, 'rejected');

        $revision = $this->createPost('Revision active');
        $this->attachCandidate($revision, 'needs_revision');

        $this->createPost('Legacy active without candidate');

        $inactive = $this->createPost('Verified inactive', 'inactive');
        $this->attachCandidate($inactive, 'verified');

        $multiple = $this->createPost('Multiple sources full', 'full');
        $this->attachCandidate($multiple, 'pending_review');
        $this->attachCandidate($multiple, 'verified');

        $response = $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonStructure(['data', 'planning_candidates']);

        $this->assertSame(
            [$multiple->id, $verified->id],
            collect($response->json('data'))->pluck('id')->all(),
        );
        $response->assertJsonPath('planning_candidates', []);
    }

    public function test_nearby_search_applies_verified_gate_without_changing_distance_metadata(): void
    {
        $verified = $this->createPost('Nearby verified');
        $this->attachCandidate($verified, 'verified');
        $pending = $this->createPost('Nearby pending');
        $this->attachCandidate($pending, 'pending_review');

        $this->postJson('/api/v1/evacuation-posts/nearby', [
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'radius_km' => 10,
        ])
            ->assertOk()
            ->assertJsonPath('meta.distance_type', 'straight_line_haversine')
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.id', $verified->id);
    }

    public function test_public_web_list_and_detail_hide_unverified_legacy_posts(): void
    {
        $legacy = $this->createPost('Legacy unverified');
        $verified = $this->createPost('Verified location');
        $this->attachCandidate($verified, 'verified');

        $this->get(route('evacuation-posts.index'))
            ->assertOk()
            ->assertSee('Verified location')
            ->assertDontSee('Legacy unverified');

        $this->get(route('evacuation-posts.show', $legacy->id))->assertNotFound();
        $this->get(route('evacuation-posts.show', $verified->id))
            ->assertOk()
            ->assertSee('Verified location');
    }

    public function test_directions_endpoint_does_not_return_a_route_to_an_unverified_post(): void
    {
        $post = $this->createPost('Unverified route destination');

        $this->postJson('/api/v1/evacuation-posts/'.$post->id.'/directions', [
            'latitude' => -0.8964,
            'longitude' => 100.3555,
        ])->assertNotFound();
    }

    public function test_location_analysis_does_not_expose_unverified_evacuation_records(): void
    {
        $pending = $this->createPost('Pending location for analysis');
        $this->attachCandidate($pending, 'pending_review');

        $this->postJson('/api/v1/location-analysis', [
            'latitude' => -0.9492,
            'longitude' => 100.3543,
            'year' => 2025,
        ])
            ->assertOk()
            ->assertJsonMissingPath('data.evacuation_posts')
            ->assertJsonMissingPath('data.nearby_evacuation_posts');
    }

    public function test_public_evacuation_query_fails_closed_when_provenance_schema_is_missing(): void
    {
        $this->createPost('Legacy without provenance schema');
        Schema::shouldReceive('hasTable')
            ->once()
            ->with('external_evacuation_records')
            ->andReturnFalse();

        $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('planning_candidates', []);
    }

    public function test_admin_management_can_still_view_an_unverified_operational_post(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $post = $this->createPost('Admin review required');

        $this->actingAs($admin)
            ->get(route('operational.evacuation-posts.index'))
            ->assertOk()
            ->assertSee($post->name);
    }

    public function test_admin_inventory_includes_inactive_post_while_public_endpoint_hides_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $post = $this->createPost('Inactive admin inventory', 'inactive');
        $this->attachCandidate($post, 'verified');

        $this->actingAs($admin)->getJson('/api/v1/operations/evacuation-posts?status=inactive')
            ->assertOk()->assertJsonPath('data.0.id', $post->id)->assertJsonPath('data.0.status', 'inactive');
        $this->getJson('/api/v1/evacuation-posts')->assertOk()->assertJsonMissing(['id' => $post->id]);
    }

    public function test_admin_inventory_is_denied_to_public_and_field_roles(): void
    {
        foreach (['masyarakat', 'petugas_lapangan'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->getJson('/api/v1/operations/evacuation-posts')->assertForbidden();
        }
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $this->actingAs($inactiveAdmin)->getJson('/api/v1/operations/evacuation-posts')->assertForbidden();
    }

    private function createPost(string $name, string $status = 'available'): EvacuationPost
    {
        return EvacuationPost::query()->create([
            'name' => $name,
            'address' => 'Padang, Sumatera Barat',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'status' => $status,
        ]);
    }

    private function attachCandidate(EvacuationPost $post, string $verificationStatus): void
    {
        $source = ExternalDataSource::query()->create([
            'name' => 'Sumber '.$post->name.' '.$verificationStatus,
            'slug' => strtolower(str_replace(' ', '-', $post->name.'-'.$verificationStatus)).'-'.fake()->unique()->numberBetween(1000, 999999),
            'source_type' => 'manual',
            'is_active' => true,
        ]);

        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'evacuation_post_id' => $post->id,
            'record_key' => 'record-'.fake()->unique()->numberBetween(1000, 999999),
            'name' => $post->name,
            'address' => $post->address,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
            'verification_status' => $verificationStatus,
        ]);
    }
}
