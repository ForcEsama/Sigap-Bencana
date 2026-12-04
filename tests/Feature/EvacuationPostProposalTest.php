<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostMetadata;
use App\Models\EvacuationPostReview;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use App\Services\EvacuationPostProposalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class EvacuationPostProposalTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_stores_stable_baseline_and_proposal_without_mutating_target(): void
    {
        $submitter = $this->createAdmin();
        $post = $this->createVerifiedPost();

        $this->actingAs($submitter)
            ->get(route('operational.evacuation-posts.edit', $post))
            ->assertOk()
            ->assertSee('Kirim proposal untuk ditinjau')
            ->assertDontSee('name="status"');

        $this->actingAs($submitter)
            ->post(route('operational.evacuation-posts.proposal', $post), $this->proposalPayload())
            ->assertRedirect();

        $proposal = ExternalEvacuationRecord::query()->where('proposal_target_evacuation_post_id', $post->id)->firstOrFail();
        $this->assertSame('pending_review', $proposal->verification_status);
        $this->assertNull($proposal->evacuation_post_id);
        $this->assertSame((string) $submitter->id, (string) $proposal->submitted_by);
        $this->assertSame(1, (int) $proposal->revision_number);
        $this->assertNull($proposal->revision_of_record_id);
        $this->assertSame('update_existing', data_get($proposal->normalized_payload, 'operation'));
        $this->assertSame((string) $post->id, (string) data_get($proposal->normalized_payload, 'target_post_id'));
        $this->assertSame(
            data_get($proposal->normalized_payload, 'baseline_fingerprint'),
            app(EvacuationPostProposalService::class)->fingerprint(data_get($proposal->normalized_payload, 'baseline_snapshot')),
        );
        $this->assertSame(
            data_get($proposal->normalized_payload, 'proposed_fingerprint'),
            app(EvacuationPostProposalService::class)->fingerprint(data_get($proposal->normalized_payload, 'proposed_payload')),
        );

        $this->actingAs($submitter)
            ->post(route('operational.evacuation-posts.proposal', $post), $this->proposalPayload())
            ->assertRedirect(route('operational.evacuation-candidates.show', $proposal));
        $this->assertDatabaseCount('external_evacuation_records', 2);

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $post->id,
            'name' => 'Posko Terverifikasi',
            'status' => 'available',
            'current_occupancy' => 23,
        ]);
        $this->assertDatabaseHas('evacuation_post_metadata', [
            'evacuation_post_id' => $post->id,
            'source_name' => 'Sumber awal terverifikasi',
        ]);
    }

    public function test_submitter_cannot_approve_own_proposal(): void
    {
        $submitter = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $proposal = $this->submitProposal($submitter, $post);

        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.approve', $proposal))
            ->assertForbidden();

        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $proposal->id,
            'verification_status' => 'pending_review',
            'evacuation_post_id' => null,
        ]);
        $this->assertSame('Posko Terverifikasi', $post->fresh()->name);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    public function test_different_reviewer_applies_allowlisted_fields_and_preserves_operational_state(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $proposal = $this->submitProposal($submitter, $post);

        $this->actingAs($reviewer)
            ->get(route('operational.evacuation-candidates.show', $proposal))
            ->assertOk()
            ->assertSee('Proposal perubahan lokasi existing')
            ->assertSee('Posko Terverifikasi')
            ->assertSee('Posko Usulan');

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $proposal))
            ->assertRedirect(route('operational.evacuation-candidates.show', $proposal));

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $post->id,
            'name' => 'Posko Usulan',
            'address' => 'Alamat usulan, Kota Padang',
            'status' => 'available',
            'current_occupancy' => 23,
        ]);
        $this->assertDatabaseHas('evacuation_post_metadata', [
            'evacuation_post_id' => $post->id,
            'source_name' => 'Peta jalur evakuasi Kota Padang (pembaruan)',
        ]);
        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $proposal->id,
            'evacuation_post_id' => $post->id,
            'proposal_target_evacuation_post_id' => $post->id,
            'verification_status' => 'verified',
            'reviewed_by' => $reviewer->id,
        ]);

        $review = EvacuationPostReview::query()->where('external_evacuation_record_id', $proposal->id)->firstOrFail();
        $this->assertSame(EvacuationPostReview::DECISION_APPROVED, $review->decision);
        $this->assertSame('update_existing', data_get($review->changes_snapshot, 'operation'));
        $this->assertSame('Posko Terverifikasi', data_get($review->changes_snapshot, 'before.post.name'));
        $this->assertSame('Posko Usulan', data_get($review->changes_snapshot, 'after.post.name'));
        $this->assertContains('post.name', data_get($review->changes_snapshot, 'changed_fields'));
    }

    public function test_stale_baseline_returns_409_without_applying_or_verifying_proposal(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $proposal = $this->submitProposal($submitter, $post);
        $post->update(['name' => 'Nama diubah oleh pengelola']);

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $proposal))
            ->assertStatus(409)
            ->assertSee('stale');

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $post->id,
            'name' => 'Nama diubah oleh pengelola',
            'status' => 'available',
            'current_occupancy' => 23,
        ]);
        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $proposal->id,
            'evacuation_post_id' => null,
            'verification_status' => 'pending_review',
        ]);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    public function test_target_cannot_be_supplied_and_legacy_direct_update_is_blocked(): void
    {
        $submitter = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $otherPost = $this->createVerifiedPost('Posko Lain');

        $this->actingAs($submitter)
            ->from(route('operational.evacuation-posts.edit', $post))
            ->post(route('operational.evacuation-posts.proposal', $post), [
                ...$this->proposalPayload(),
                'proposal_target_evacuation_post_id' => $otherPost->id,
                'status' => 'inactive',
                'current_occupancy' => 0,
            ])
            ->assertSessionHasErrors(['proposal_target_evacuation_post_id', 'status', 'current_occupancy']);

        $this->actingAs($submitter)
            ->patch(route('operational.evacuation-posts.update', $post), ['name' => 'Direct patch'])
            ->assertStatus(409);

        $this->assertDatabaseCount('external_evacuation_records', 2);
        $this->assertSame('Posko Terverifikasi', $post->fresh()->name);
    }

    public function test_duplicate_approval_is_rejected_after_first_commit(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $proposal = $this->submitProposal($submitter, $post);

        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.approve', $proposal))->assertRedirect();
        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.approve', $proposal))->assertStatus(409);
        $this->assertDatabaseCount('evacuation_post_reviews', 1);
    }

    public function test_review_insert_failure_rolls_back_post_metadata_and_candidate_changes(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $proposal = $this->submitProposal($submitter, $post);
        Event::listen('eloquent.creating: '.EvacuationPostReview::class, function (): never {
            throw new RuntimeException('Simulated proposal review insert failure.');
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.approve', $proposal));
            $this->fail('Expected the simulated review insert to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated proposal review insert failure.', $exception->getMessage());
        }

        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'name' => 'Posko Terverifikasi', 'status' => 'available', 'current_occupancy' => 23]);
        $this->assertDatabaseHas('evacuation_post_metadata', ['evacuation_post_id' => $post->id, 'source_name' => 'Sumber awal terverifikasi']);
        $this->assertDatabaseHas('external_evacuation_records', ['id' => $proposal->id, 'evacuation_post_id' => null, 'verification_status' => 'pending_review']);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    public function test_pending_proposal_does_not_link_itself_as_verified_public_provenance(): void
    {
        $submitter = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $proposal = $this->submitProposal($submitter, $post);

        $this->assertNull($proposal->fresh()->evacuation_post_id);
        $this->assertSame(1, EvacuationPost::query()->publiclyAvailable()->whereKey($post->id)->count());
        $this->assertSame(1, $post->externalRecords()->where('verification_status', 'verified')->count());
        $this->assertSame(1, $post->proposalRecords()->where('verification_status', 'pending_review')->count());
    }

    public function test_proposal_needs_revision_resubmits_as_immutable_child_and_can_be_approved(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $parent = $this->submitProposal($submitter, $post);
        $parentPayload = $parent->normalized_payload;

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.decision', $parent), [
                'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
                'reason' => 'Perbarui dokumen sumber dan kapasitas.',
            ])
            ->assertRedirect();
        $post->update(['address' => 'Alamat terbaru setelah proposal awal']);

        $resubmission = [...$this->proposalPayload(), 'submission_token' => '8c3ffcf2-3301-46e4-98e3-9306b557b788', 'capacity' => 50];
        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.proposal-resubmit', $parent), $resubmission)
            ->assertRedirect();
        $child = ExternalEvacuationRecord::query()->where('revision_of_record_id', $parent->id)->firstOrFail();

        $this->assertSame((string) $parent->revision_group_key, (string) $child->revision_group_key);
        $this->assertSame(2, (int) $child->revision_number);
        $this->assertSame((string) $parent->proposal_target_evacuation_post_id, (string) $child->proposal_target_evacuation_post_id);
        $this->assertSame((string) $submitter->id, (string) $child->submitted_by);
        $this->assertNull($child->evacuation_post_id);
        $this->assertSame('pending_review', $child->verification_status);
        $this->assertSame('Alamat terbaru setelah proposal awal', data_get($child->normalized_payload, 'baseline_snapshot.post.address'));
        $this->assertSame($parentPayload, $parent->fresh()->normalized_payload);
        $this->assertDatabaseCount('evacuation_post_reviews', 1);

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $parent))
            ->assertStatus(409);
        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.approve', $child))
            ->assertForbidden();
        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $child))
            ->assertRedirect();

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $post->id,
            'name' => 'Posko Usulan',
            'capacity' => 50,
            'current_occupancy' => 23,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('external_evacuation_records', ['id' => $parent->id, 'verification_status' => 'needs_revision']);
        $this->assertDatabaseHas('external_evacuation_records', ['id' => $child->id, 'verification_status' => 'verified', 'evacuation_post_id' => $post->id]);
        $this->assertDatabaseCount('evacuation_post_reviews', 2);
        $this->assertDatabaseHas('evacuation_post_operational_events', [
            'evacuation_post_id' => $post->id,
            'source_proposal_record_id' => $child->id,
            'action_type' => 'capacity_changed',
        ]);
    }

    public function test_proposal_resubmission_is_owned_by_root_submitter_and_idempotent(): void
    {
        $submitter = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $parent = $this->submitProposal($submitter, $post);
        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.decision', $parent), [
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Mohon lengkapi informasi sumber.',
        ])->assertRedirect();
        $payload = [...$this->proposalPayload(), 'submission_token' => '3bc57982-8b52-4b9f-a170-9dfb116f8344'];

        $this->actingAs($otherAdmin)
            ->post(route('operational.evacuation-candidates.proposal-resubmit', $parent), $payload)
            ->assertForbidden();
        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.proposal-resubmit', $parent), $payload)
            ->assertRedirect();
        $child = ExternalEvacuationRecord::query()->where('revision_of_record_id', $parent->id)->firstOrFail();
        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.proposal-resubmit', $parent), $payload)
            ->assertRedirect(route('operational.evacuation-candidates.show', $child));

        $this->assertDatabaseCount('external_evacuation_records', 3);
        $this->assertDatabaseCount('evacuation_post_reviews', 1);
    }

    public function test_capacity_approval_is_rejected_when_current_occupancy_exceeds_proposed_capacity(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $post = $this->createVerifiedPost();
        $payload = [...$this->proposalPayload(), 'capacity' => 22];
        $this->actingAs($submitter)->post(route('operational.evacuation-posts.proposal', $post), $payload)->assertRedirect();
        $proposal = ExternalEvacuationRecord::query()->where('proposal_target_evacuation_post_id', $post->id)->firstOrFail();

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $proposal))
            ->assertStatus(409)
            ->assertSee('lebih kecil daripada jumlah penghuni');

        $this->assertDatabaseHas('evacuation_posts', ['id' => $post->id, 'capacity' => 100, 'current_occupancy' => 23]);
        $this->assertDatabaseHas('external_evacuation_records', ['id' => $proposal->id, 'verification_status' => 'pending_review', 'evacuation_post_id' => null]);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function createVerifiedPost(string $name = 'Posko Terverifikasi'): EvacuationPost
    {
        $post = EvacuationPost::query()->create([
            'name' => $name,
            'description' => 'Deskripsi awal',
            'address' => 'Alamat awal, Kota Padang',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'capacity' => 100,
            'current_occupancy' => 23,
            'facilities' => 'Air bersih',
            'contact_person' => 'Petugas awal',
            'contact_phone' => '0751000000',
            'status' => 'available',
        ]);
        EvacuationPostMetadata::query()->create([
            'evacuation_post_id' => $post->id,
            'district_code' => '1371',
            'district_name' => 'Kota Padang',
            'province_name' => 'Sumatera Barat',
            'source_name' => 'Sumber awal terverifikasi',
            'source_document' => 'Dokumen awal',
        ]);
        $source = ExternalDataSource::query()->create([
            'name' => 'Sumber existing terverifikasi',
            'slug' => 'verified-existing-'.fake()->unique()->numberBetween(1000, 999999),
            'source_type' => 'official',
            'is_active' => true,
        ]);
        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'evacuation_post_id' => $post->id,
            'record_key' => 'verified-existing-'.$post->id,
            'name' => $post->name,
            'address' => $post->address,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
            'verification_status' => 'verified',
        ]);

        return $post;
    }

    private function submitProposal(User $submitter, EvacuationPost $post): ExternalEvacuationRecord
    {
        $this->actingAs($submitter)
            ->post(route('operational.evacuation-posts.proposal', $post), $this->proposalPayload())
            ->assertRedirect();

        return ExternalEvacuationRecord::query()->where('proposal_target_evacuation_post_id', $post->id)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function proposalPayload(): array
    {
        return [
            'submission_token' => '8cc190e7-5bc7-4239-8bb3-aec83e582fcc',
            'name' => 'Posko Usulan',
            'description' => 'Deskripsi usulan',
            'address' => 'Alamat usulan, Kota Padang',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'district_code' => '1371',
            'source_name' => 'Peta jalur evakuasi Kota Padang (pembaruan)',
            'source_document' => 'Tabel Identifikasi Kota Padang edisi baru',
            'source_page' => '2',
            'capacity' => 150,
            'facilities' => 'Air bersih, toilet',
            'contact_person' => 'Petugas baru',
            'contact_phone' => '0751000001',
        ];
    }
}
