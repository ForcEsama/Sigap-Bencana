<?php

namespace Tests\Feature;

use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvacuationManualProvenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_submit_manual_location_as_pending_candidate_without_creating_public_post(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('operational.evacuation-posts.create'))
            ->assertOk()
            ->assertSee('Ajukan lokasi evakuasi');

        $this->actingAs($admin)
            ->post(route('operational.evacuation-posts.store'), $this->payload())
            ->assertRedirect();

        $candidate = ExternalEvacuationRecord::query()->firstOrFail();
        $this->assertSame('pending_review', $candidate->verification_status);
        $this->assertSame($admin->id, $candidate->submitted_by);
        $this->assertNotEmpty($candidate->revision_group_key);
        $this->assertSame(1, $candidate->revision_number);
        $this->assertNull($candidate->revision_of_record_id);
        $this->assertNull($candidate->evacuation_post_id);
        $this->assertNull($candidate->proposal_target_evacuation_post_id);
        $this->assertSame(ExternalDataSource::MANUAL_ADMIN_SLUG, $candidate->source->slug);
        $this->assertSame('1371', $candidate->import_location_code);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_metadata', 0);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);

        $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_same_submission_token_and_payload_are_idempotent(): void
    {
        $admin = $this->createAdmin();
        $payload = $this->payload();

        $this->actingAs($admin)->post(route('operational.evacuation-posts.store'), $payload)->assertRedirect();
        $this->post(route('operational.evacuation-posts.store'), $payload)->assertRedirect();

        $this->assertDatabaseCount('external_data_sources', 1);
        $this->assertDatabaseCount('external_evacuation_records', 1);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_reused_submission_token_with_different_location_payload_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $payload = $this->payload();
        $this->actingAs($admin)->post(route('operational.evacuation-posts.store'), $payload)->assertRedirect();

        $this->from(route('operational.evacuation-posts.create'))
            ->post(route('operational.evacuation-posts.store'), [...$payload, 'name' => 'Nama berbeda'])
            ->assertSessionHasErrors('submission_token');

        $this->assertDatabaseCount('external_evacuation_records', 1);
    }

    public function test_submission_cannot_set_verification_reviewer_or_operational_status(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('operational.evacuation-posts.create'))
            ->post(route('operational.evacuation-posts.store'), [...$this->payload(), 'status' => 'active', 'verification_status' => 'verified', 'reviewer_id' => $admin->id, 'submitted_by' => $admin->id, 'revision_group_key' => 'spoofed', 'revision_number' => 99, 'revision_of_record_id' => 123, 'proposal_target_evacuation_post_id' => 456])
            ->assertSessionHasErrors(['status', 'verification_status', 'reviewer_id', 'submitted_by', 'revision_group_key', 'revision_number', 'revision_of_record_id', 'proposal_target_evacuation_post_id']);

        $this->assertDatabaseCount('external_evacuation_records', 0);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_needs_revision_resubmission_creates_immutable_child_and_is_idempotent(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $initialPayload = $this->payload();

        $this->actingAs($submitter)->post(route('operational.evacuation-posts.store'), $initialPayload)->assertRedirect();
        $original = ExternalEvacuationRecord::query()->firstOrFail();
        $originalPayload = $original->normalized_payload;
        $groupKey = $original->revision_group_key;

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.decision', $original), [
                'decision' => 'needs_revision',
                'reason' => 'Lengkapi keterangan fasilitas.',
            ])->assertRedirect();
        $original->refresh();
        $payload = [...$initialPayload, 'submission_token' => '671a3b30-6cf2-48e8-8d4f-05e16c3a91af', 'name' => 'Posko Aman Uji Revisi', 'facilities' => 'Air bersih, toilet, ruang kesehatan'];

        $this->actingAs($submitter)
            ->get(route('operational.evacuation-candidates.resubmit-form', $original))
            ->assertOk()
            ->assertSee('Lengkapi keterangan fasilitas.')
            ->assertSee('Posko Aman Uji');

        $this->post(route('operational.evacuation-candidates.resubmit', $original), $payload)->assertRedirect();
        $child = ExternalEvacuationRecord::query()->where('id', '<>', $original->id)->firstOrFail();
        $this->post(route('operational.evacuation-candidates.resubmit', $original), $payload)->assertRedirect();

        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertSame($groupKey, $child->revision_group_key);
        $this->assertSame(2, $child->revision_number);
        $this->assertSame($original->id, $child->revision_of_record_id);
        $this->assertSame($submitter->id, $child->submitted_by);
        $this->assertSame('pending_review', $child->verification_status);
        $this->assertNull($child->evacuation_post_id);
        $this->assertNull($child->proposal_target_evacuation_post_id);
        $this->assertSame('manual:revision:'.$payload['submission_token'], $child->record_key);
        $this->assertSame($originalPayload, $original->fresh()->normalized_payload);
        $this->assertSame('needs_revision', $original->fresh()->verification_status);
        $this->assertDatabaseCount('evacuation_post_reviews', 1);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->get(route('operational.evacuation-candidates.show', $original))->assertOk()->assertSee('Versi dan riwayat review');
    }

    public function test_resubmission_rejects_reused_token_with_different_payload_and_non_owner(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $this->actingAs($submitter)->post(route('operational.evacuation-posts.store'), $this->payload())->assertRedirect();
        $original = ExternalEvacuationRecord::query()->firstOrFail();
        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.decision', $original), [
            'decision' => 'needs_revision', 'reason' => 'Perlu koreksi.',
        ])->assertRedirect();
        $payload = [...$this->payload(), 'submission_token' => '8d49ac23-3a4e-497e-9d39-d1716ba793c0'];

        $this->actingAs($otherAdmin)
            ->post(route('operational.evacuation-candidates.resubmit', $original), $payload)
            ->assertForbidden();
        $nonAdmin = User::factory()->create(['role' => 'masyarakat', 'is_active' => true]);
        $this->actingAs($nonAdmin)
            ->post(route('operational.evacuation-candidates.resubmit', $original), $payload)
            ->assertForbidden();

        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.resubmit', $original), $payload)
            ->assertRedirect();
        $this->from(route('operational.evacuation-candidates.resubmit-form', $original))
            ->post(route('operational.evacuation-candidates.resubmit', $original), [...$payload, 'name' => 'Payload berubah'])
            ->assertSessionHasErrors('submission_token');

        $this->assertDatabaseCount('external_evacuation_records', 2);
    }

    public function test_old_version_cannot_be_resubmitted_after_a_child_exists(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $this->actingAs($submitter)->post(route('operational.evacuation-posts.store'), $this->payload())->assertRedirect();
        $original = ExternalEvacuationRecord::query()->firstOrFail();
        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.decision', $original), [
            'decision' => 'needs_revision', 'reason' => 'Perlu koreksi.',
        ])->assertRedirect();
        $this->actingAs($submitter)->post(route('operational.evacuation-candidates.resubmit', $original), [
            ...$this->payload(), 'submission_token' => '7d745a47-8c31-45d8-9bac-64a5dc33fa57',
        ])->assertRedirect();

        $this->post(route('operational.evacuation-candidates.resubmit', $original), [
            ...$this->payload(), 'submission_token' => 'c4f3bc63-0ef2-4c21-9887-0c6b3e2aeb7c',
        ])->assertStatus(409);
        $this->assertDatabaseCount('external_evacuation_records', 2);
    }

    public function test_non_admin_cannot_submit_manual_location(): void
    {
        $user = User::factory()->create(['role' => 'masyarakat', 'is_active' => true]);

        $this->actingAs($user)
            ->post(route('operational.evacuation-posts.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('external_evacuation_records', 0);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'submission_token' => '3f44bb9d-f230-4ff8-93b9-8a3ad6e610a7',
            'name' => 'Posko Aman Uji',
            'category' => 'Gedung',
            'description' => 'Gedung serbaguna untuk pengungsian.',
            'address' => 'Padang, Sumatera Barat',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'district_code' => '1371',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
            'source_page' => '1',
            'capacity' => 120,
            'facilities' => 'Air bersih, toilet',
            'contact_person' => 'Petugas',
            'contact_phone' => '0751000000',
        ];
    }
}
