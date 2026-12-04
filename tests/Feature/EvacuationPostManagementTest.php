<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvacuationPostManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_and_deactivate_existing_evacuation_place_without_deleting_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $payload = $this->validPayload();
        $post = EvacuationPost::query()->create([
            'name' => 'Posko yang sudah tercatat',
            'description' => 'Data operasional existing.',
            'address' => 'Padang',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'capacity' => 80,
            'current_occupancy' => 17,
            'status' => 'available',
        ]);
        $post->metadata()->create([
            'district_code' => '1371',
            'district_name' => 'Kota Padang',
            'province_name' => 'Sumatera Barat',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
        ]);
        $source = ExternalDataSource::query()->create([
            'name' => 'Sumber terverifikasi uji',
            'slug' => 'verified-test-source',
            'source_type' => 'official',
            'is_active' => true,
        ]);
        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'evacuation_post_id' => $post->id,
            'record_key' => 'verified-post-'.$post->id,
            'name' => $post->name,
            'address' => $post->address,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
            'verification_status' => 'verified',
        ]);

        $this->actingAs($admin)
            ->post(route('operational.evacuation-posts.proposal', $post), [...collect($payload)->except('status')->all(), 'submission_token' => '298386a4-e47f-4320-a2f6-bf35e112ab99'])
            ->assertRedirect();
        $candidate = ExternalEvacuationRecord::query()->where('proposal_target_evacuation_post_id', $post->id)->firstOrFail();
        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'name' => 'Posko yang sudah tercatat', 'status' => 'available']);
        $this->assertNull($candidate->evacuation_post_id);
        $this->assertSame('update_existing', data_get($candidate->normalized_payload, 'operation'));
        $this->assertNotEmpty(data_get($candidate->normalized_payload, 'baseline_fingerprint'));
        $this->assertNotEmpty(data_get($candidate->normalized_payload, 'proposed_fingerprint'));

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $candidate))
            ->assertRedirect();
        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'name' => 'Posko Aman', 'status' => 'available', 'current_occupancy' => 17]);
        $this->assertDatabaseHas('evacuation_post_metadata', ['evacuation_post_id' => $post->id, 'source_name' => 'Peta jalur evakuasi Kota Padang']);
        $this->assertDatabaseHas('external_evacuation_records', ['id' => $candidate->id, 'evacuation_post_id' => $post->id, 'verification_status' => 'verified']);

        $this->actingAs($reviewer)
            ->patch(route('operational.evacuation-posts.status', $post), [
                'status' => 'inactive',
                'reason' => 'Lokasi ditutup untuk sementara.',
                'request_uuid' => '8410dc2a-b45c-4ec9-9e07-25c695bce734',
            ])
            ->assertRedirect(route('operational.evacuation-posts.index'));
        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('evacuation_post_metadata', ['evacuation_post_id' => $post->id]);
        $this->assertDatabaseHas('evacuation_post_operational_events', [
            'evacuation_post_id' => $post->id,
            'actor_id' => $reviewer->id,
            'action_type' => 'status_changed',
            'reason' => 'Lokasi ditutup untuk sementara.',
        ]);
    }

    public function test_legacy_patch_update_is_blocked_without_writing_operational_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $post = EvacuationPost::query()->create([
            'name' => 'Nama awal', 'address' => 'Alamat awal', 'latitude' => -0.8964,
            'longitude' => 100.3555, 'status' => 'available', 'current_occupancy' => 9,
        ]);

        $this->actingAs($admin)
            ->patch(route('operational.evacuation-posts.update', $post), [...$this->validPayload(), 'name' => 'Tidak boleh langsung berubah'])
            ->assertStatus(409);

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $post->id,
            'name' => 'Nama awal',
            'address' => 'Alamat awal',
            'status' => 'available',
            'current_occupancy' => 9,
        ]);
        $this->assertDatabaseCount('external_evacuation_records', 0);
    }

    public function test_management_table_header_is_distinct_from_the_page_background(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        EvacuationPost::query()->create([
            'name' => 'Posko uji header tabel',
            'description' => 'Data untuk pemeriksaan tampilan.',
            'address' => 'Padang',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'current_occupancy' => 0,
            'status' => 'available',
        ]);

        $html = $this->actingAs($admin)
            ->get(route('operational.evacuation-posts.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<thead class="border-b border-ink bg-ink text-white">/', $html);
        $this->assertDoesNotMatchRegularExpression('/<thead[^>]*bg-rose-50/', $html);
        $this->assertStringContainsString('scope="col"', $html);
    }

    public function test_non_admin_cannot_manage_evacuation_places(): void
    {
        $user = User::factory()->create(['role' => 'masyarakat', 'is_active' => true]);

        $this->actingAs($user)
            ->get(route('operational.evacuation-posts.index'))
            ->assertForbidden();
        $this->actingAs($user)
            ->post(route('operational.evacuation-posts.store'), $this->candidatePayload())
            ->assertForbidden();
    }

    public function test_evacuation_place_validation_rejects_coordinates_outside_indonesia(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->from(route('operational.evacuation-posts.create'))
            ->post(route('operational.evacuation-posts.store'), [...$this->candidatePayload(), 'latitude' => 45])
            ->assertSessionHasErrors('latitude');
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_evacuation_place_validation_rejects_a_district_that_does_not_match_coordinates(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->from(route('operational.evacuation-posts.create'))
            ->post(route('operational.evacuation-posts.store'), [...$this->candidatePayload(), 'district_code' => '3171'])
            ->assertSessionHasErrors('district_code');

        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_metadata', 0);
    }

    public function test_public_pages_and_api_do_not_expose_inactive_evacuation_places(): void
    {
        $inactive = EvacuationPost::query()->create([
            ...$this->validPayload(),
            'status' => 'inactive',
            'current_occupancy' => 0,
        ]);

        $this->get(route('evacuation-posts.index'))->assertOk()->assertDontSee($inactive->name);
        $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    /** @return array<string, mixed> */
    private function validPayload(): array
    {
        return [
            'name' => 'Posko Aman',
            'category' => 'Gedung',
            'description' => 'Gedung serbaguna.',
            'address' => 'Padang',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'district_code' => '1371',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
            'source_page' => '1',
            'capacity' => 120,
            'facilities' => 'Air bersih',
            'contact_person' => 'Petugas',
            'contact_phone' => '0751000000',
            'status' => 'available',
        ];
    }

    /** @return array<string, mixed> */
    private function candidatePayload(): array
    {
        $payload = $this->validPayload();
        unset($payload['status']);

        return [...$payload, 'submission_token' => '3f44bb9d-f230-4ff8-93b9-8a3ad6e610a7'];
    }
}
