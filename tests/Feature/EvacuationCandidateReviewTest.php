<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostReview;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class EvacuationCandidateReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_candidate_list_and_non_admin_is_forbidden(): void
    {
        $padangCandidate = $this->createPadangCandidate();
        $otherCandidate = $this->createCandidate();

        $this->actingAs($this->createAdmin())
            ->get(route('operational.evacuation-candidates.index'))
            ->assertOk()
            ->assertSee($padangCandidate->name)
            ->assertDontSee($otherCandidate->name);

        $this->get(route('operational.evacuation-candidates.index', ['source' => 'all']))
            ->assertOk()
            ->assertSee($padangCandidate->name)
            ->assertSee($otherCandidate->name);

        $user = User::factory()->create(['role' => 'masyarakat', 'is_active' => true]);
        $this->actingAs($user)
            ->get(route('operational.evacuation-candidates.show', $padangCandidate))
            ->assertForbidden();
    }

    public function test_admin_candidate_api_reuses_review_workflow_and_records_reviewer(): void
    {
        $admin = $this->createAdmin();
        $candidate = $this->createCandidate();
        $this->actingAs($admin)->getJson('/api/v1/operations/evacuation-candidates')
            ->assertOk()->assertJsonPath('data.0.id', $candidate->id);
        $this->getJson('/api/v1/operations/evacuation-candidates/'.$candidate->id)
            ->assertOk()->assertJsonPath('data.id', $candidate->id)->assertJsonStructure(['data' => ['reviews', 'revisions', 'can_approve', 'provenance']]);
        $this->postJson('/api/v1/operations/evacuation-candidates/'.$candidate->id.'/decision', [
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Mohon lengkapi bukti lokasi.',
        ])->assertOk();
        $this->assertDatabaseHas('evacuation_post_reviews', [
            'external_evacuation_record_id' => $candidate->id,
            'reviewer_id' => $admin->id,
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
        ]);
    }

    public function test_candidate_admin_api_rejects_non_admin_and_inactive_admin(): void
    {
        $candidate = $this->createCandidate();
        foreach ([
            User::factory()->create(['role' => 'masyarakat', 'is_active' => true]),
            User::factory()->create(['role' => 'petugas_lapangan', 'is_active' => true]),
            User::factory()->create(['role' => 'admin', 'is_active' => false]),
        ] as $user) {
            $this->actingAs($user)->getJson('/api/v1/operations/evacuation-candidates/'.$candidate->id)->assertForbidden();
        }
    }

    public function test_reject_and_request_revision_require_a_reason_and_append_review_history(): void
    {
        $admin = $this->createAdmin();
        $candidate = $this->createCandidate();

        $this->actingAs($admin)
            ->from(route('operational.evacuation-candidates.show', $candidate))
            ->post(route('operational.evacuation-candidates.decision', $candidate), [
                'decision' => EvacuationPostReview::DECISION_REJECTED,
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->post(route('operational.evacuation-candidates.decision', $candidate), [
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Mohon lengkapi alamat dan sumber dokumen.',
        ])->assertRedirect(route('operational.evacuation-candidates.show', $candidate));

        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'verification_status' => 'needs_revision',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('evacuation_post_reviews', [
            'external_evacuation_record_id' => $candidate->id,
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Mohon lengkapi alamat dan sumber dokumen.',
        ]);

        $this->post(route('operational.evacuation-candidates.decision', $candidate), [
            'decision' => EvacuationPostReview::DECISION_REJECTED,
            'reason' => 'Sumber tidak dapat membuktikan lokasi tersebut.',
        ])->assertRedirect(route('operational.evacuation-candidates.show', $candidate));

        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'verification_status' => 'rejected',
        ]);
        $this->assertDatabaseHas('evacuation_post_reviews', [
            'external_evacuation_record_id' => $candidate->id,
            'decision' => EvacuationPostReview::DECISION_REJECTED,
            'reason' => 'Sumber tidak dapat membuktikan lokasi tersebut.',
        ]);
        $this->assertDatabaseCount('evacuation_post_reviews', 2);
    }

    public function test_approval_links_existing_post_without_overwriting_it_and_preserves_history(): void
    {
        $admin = $this->createAdmin();
        $candidate = $this->createCandidate();
        $post = EvacuationPost::query()->create([
            'name' => 'Posko terverifikasi',
            'description' => 'Informasi operasional yang sudah disahkan.',
            'address' => 'Alamat yang sudah disahkan',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'status' => 'active',
        ]);
        $candidate->reviews()->create([
            'reviewer_id' => $admin->id,
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Riwayat sebelumnya tetap disimpan.',
            'reviewed_at' => now()->subMinute(),
        ]);

        $this->actingAs($admin)
            ->post(route('operational.evacuation-candidates.approve', $candidate), [
                'target' => 'existing',
                'evacuation_post_id' => $post->id,
            ])
            ->assertRedirect(route('operational.evacuation-candidates.show', $candidate));

        $this->assertDatabaseHas('evacuation_posts', [
            'id' => $post->id,
            'name' => 'Posko terverifikasi',
            'address' => 'Alamat yang sudah disahkan',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'evacuation_post_id' => $post->id,
            'verification_status' => 'verified',
        ]);
        $this->assertDatabaseCount('evacuation_post_reviews', 2);
    }

    public function test_new_approved_post_is_created_inactive_and_candidate_cannot_be_linked_elsewhere(): void
    {
        $admin = $this->createAdmin();
        $candidate = $this->createCandidate();

        $this->actingAs($admin)
            ->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertRedirect(route('operational.evacuation-candidates.show', $candidate));

        $newPostId = $candidate->fresh()->evacuation_post_id;
        $this->assertNotNull($newPostId);
        $this->assertDatabaseHas('evacuation_posts', ['id' => $newPostId, 'status' => 'inactive']);

        $otherPost = EvacuationPost::query()->create([
            'name' => 'Lokasi lain',
            'address' => 'Alamat lain',
            'latitude' => -0.9,
            'longitude' => 100.3,
            'status' => 'inactive',
        ]);

        $this->post(route('operational.evacuation-candidates.approve', $candidate), [
            'target' => 'existing',
            'evacuation_post_id' => $otherPost->id,
        ])->assertStatus(409);

        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'evacuation_post_id' => $newPostId,
        ]);
        $this->assertDatabaseCount('evacuation_post_reviews', 1);
    }

    public function test_manual_candidate_approval_creates_inactive_post_and_metadata_before_publication(): void
    {
        $admin = $this->createAdmin();
        $submitter = $this->createAdmin();
        $source = ExternalDataSource::query()->create([
            'name' => 'Input Manual Admin SIGAP BENCANA',
            'slug' => ExternalDataSource::MANUAL_ADMIN_SLUG,
            'source_type' => 'manual',
            'provider_name' => 'Admin SIGAP BENCANA',
            'is_active' => true,
        ]);
        $candidate = ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'record_key' => 'manual:approval-test',
            'name' => 'Posko Manual Terverifikasi',
            'address' => 'Padang, Sumatera Barat',
            'description' => 'Gedung serbaguna.',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'import_location_code' => '1371',
            'verification_status' => 'pending_review',
            'normalized_payload' => [
                'manual_submission' => [
                    'action' => 'create',
                    'category' => 'Gedung',
                    'capacity' => 120,
                    'facilities' => 'Air bersih, toilet',
                    'contact' => ['person' => 'Petugas', 'phone' => '0751000000'],
                    'administrative_area' => ['district_code' => '1371', 'district_name' => 'Kota Padang', 'province_name' => 'Sumatera Barat'],
                    'evidence' => ['source_name' => 'Peta jalur evakuasi Kota Padang', 'source_url' => null, 'source_document' => 'Tabel Identifikasi Kota Padang', 'source_page' => '1'],
                ],
            ],
        ]);
        $candidate->forceFill([
            'submitted_by' => $submitter->id,
            'revision_group_key' => (string) Str::uuid(),
            'revision_number' => 1,
        ])->save();

        $this->actingAs($admin)
            ->get(route('operational.evacuation-candidates.show', $candidate))
            ->assertOk()
            ->assertSee('Informasi pengajuan manual')
            ->assertSee('Tabel Identifikasi Kota Padang');

        $this->actingAs($admin)
            ->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'existing', 'evacuation_post_id' => '1'])
            ->assertSessionHasErrors('target');

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertRedirect(route('operational.evacuation-candidates.show', $candidate))
            ->assertSessionHasNoErrors();

        $post = EvacuationPost::query()->firstOrFail();
        $this->assertSame('inactive', $post->status);
        $this->assertSame(0, $post->current_occupancy);
        $this->assertSame('Gedung', $post->category);
        $this->assertSame(120, $post->capacity);
        $this->assertSame('Air bersih, toilet', $post->facilities);
        $this->assertSame('Petugas', $post->contact_person);
        $this->assertDatabaseHas('evacuation_post_metadata', [
            'evacuation_post_id' => $post->id,
            'district_code' => '1371',
            'district_name' => 'Kota Padang',
            'province_name' => 'Sumatera Barat',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
            'source_page' => '1',
        ]);
        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'evacuation_post_id' => $post->id,
            'verification_status' => 'verified',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('evacuation_post_reviews', [
            'external_evacuation_record_id' => $candidate->id,
            'decision' => EvacuationPostReview::DECISION_APPROVED,
        ]);
        $this->getJson('/api/v1/evacuation-posts')->assertOk()->assertJsonPath('data', []);

        $post->update(['status' => 'available']);
        $this->getJson('/api/v1/evacuation-posts')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Posko Manual Terverifikasi']);
    }

    public function test_manual_submitter_cannot_approve_but_a_different_reviewer_can(): void
    {
        $submitter = $this->createAdmin();
        $this->actingAs($submitter)->post(route('operational.evacuation-posts.store'), [
            'submission_token' => 'a9618685-b2bb-45f8-8510-2b5fd353a7cf',
            'name' => 'Posko Self Approval Uji',
            'category' => 'Gedung',
            'description' => 'Uji pembatas self approval.',
            'address' => 'Padang, Sumatera Barat',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'district_code' => '1371',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
        ])->assertRedirect();
        $candidate = ExternalEvacuationRecord::query()->firstOrFail();

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertForbidden();
        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'verification_status' => 'pending_review',
            'evacuation_post_id' => null,
        ]);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);

        $reviewer = $this->createAdmin();
        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertRedirect();
        $post = EvacuationPost::query()->firstOrFail();
        $this->assertSame('inactive', $post->status);
        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'verification_status' => 'verified',
            'reviewed_by' => $reviewer->id,
        ]);
    }

    public function test_legacy_manual_candidate_without_submitter_is_held_from_approval(): void
    {
        $reviewer = $this->createAdmin();
        $source = ExternalDataSource::query()->create([
            'name' => 'Input Manual Admin SIGAP BENCANA',
            'slug' => ExternalDataSource::MANUAL_ADMIN_SLUG,
            'source_type' => 'manual',
            'provider_name' => 'Admin SIGAP BENCANA',
            'is_active' => true,
        ]);
        $candidate = ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'record_key' => 'manual:legacy-null-submitter',
            'name' => 'Kandidat Manual Lama',
            'address' => 'Padang, Sumatera Barat',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'import_location_code' => '1371',
            'verification_status' => 'pending_review',
            'normalized_payload' => ['manual_submission' => [
                'action' => 'create',
                'administrative_area' => ['district_code' => '1371', 'district_name' => 'Kota Padang', 'province_name' => 'Sumatera Barat'],
                'evidence' => ['source_name' => 'Peta jalur evakuasi Kota Padang', 'source_document' => 'Tabel Identifikasi Kota Padang'],
            ]],
        ]);

        $this->actingAs($reviewer)
            ->get(route('operational.evacuation-candidates.show', $candidate))
            ->assertOk()
            ->assertSee('Approval ditahan')
            ->assertDontSee('Simpan persetujuan');

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertStatus(409)
            ->assertSee('Pengaju kandidat manual tidak tercatat');
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    public function test_rejected_and_verified_manual_candidates_cannot_be_resubmitted(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $rejected = $this->createManualCandidate($submitter, 'manual:rejected-resubmission');
        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.decision', $rejected), [
            'decision' => 'rejected', 'reason' => 'Bukti sumber tidak cukup.',
        ])->assertRedirect();

        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.resubmit', $rejected), $this->manualResubmissionPayload())
            ->assertStatus(409);

        $verified = $this->createManualCandidate($submitter, 'manual:verified-resubmission');
        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $verified), ['target' => 'new'])
            ->assertRedirect();
        $this->actingAs($submitter)
            ->post(route('operational.evacuation-candidates.resubmit', $verified), [...$this->manualResubmissionPayload(), 'submission_token' => '07f6bf09-8cc9-48ca-b788-10afd26c1c0c'])
            ->assertStatus(409);
    }

    public function test_previous_manual_revision_cannot_be_approved_after_child_revision_exists(): void
    {
        $submitter = $this->createAdmin();
        $reviewer = $this->createAdmin();
        $this->actingAs($submitter)->post(route('operational.evacuation-posts.store'), [
            ...$this->manualResubmissionPayload(),
            'submission_token' => '67ac0402-22b0-4d0b-a0a8-47bb41f92230',
        ])->assertRedirect();
        $original = ExternalEvacuationRecord::query()->firstOrFail();
        $this->actingAs($reviewer)->post(route('operational.evacuation-candidates.decision', $original), [
            'decision' => 'needs_revision', 'reason' => 'Lengkapi alamat.',
        ])->assertRedirect();
        $this->actingAs($submitter)->post(route('operational.evacuation-candidates.resubmit', $original), [
            ...$this->manualResubmissionPayload(),
            'submission_token' => '8504646d-373d-4458-841d-3a92c6cb535d',
        ])->assertRedirect();

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.approve', $original), ['target' => 'new'])
            ->assertStatus(409)
            ->assertSee('Versi lama tidak dapat disetujui');
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_failed_review_insert_rolls_back_candidate_and_post_changes(): void
    {
        $admin = $this->createAdmin();
        $candidate = $this->createCandidate();
        Event::listen('eloquent.creating: '.EvacuationPostReview::class, function (): never {
            throw new RuntimeException('Simulated review insert failure.');
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($admin)->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new']);
            $this->fail('Expected the simulated review insert to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated review insert failure.', $exception->getMessage());
        }

        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $candidate->id,
            'evacuation_post_id' => null,
            'verification_status' => 'pending_review',
        ]);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function createCandidate(): ExternalEvacuationRecord
    {
        $source = ExternalDataSource::query()->create([
            'name' => 'Sumber uji',
            'slug' => 'sumber-uji-'.fake()->unique()->numberBetween(1000, 999999),
            'source_type' => 'manual',
            'is_active' => true,
        ]);

        return ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'record_key' => 'record-'.fake()->unique()->numberBetween(1000, 999999),
            'name' => 'Titik Evakuasi Uji',
            'address' => 'Padang, Sumatera Barat',
            'description' => 'Gedung evakuasi untuk pengujian.',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'verification_status' => 'pending_review',
        ]);
    }

    private function createPadangCandidate(): ExternalEvacuationRecord
    {
        $source = ExternalDataSource::query()->firstOrCreate(
            ['slug' => 'padang-tea-planning-csv'],
            ['name' => 'CSV Perencanaan Padang', 'source_type' => 'csv', 'is_active' => false],
        );

        $candidate = ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'record_key' => 'padang-'.fake()->unique()->numberBetween(1000, 999999),
            'external_record_id' => 'A1',
            'name' => 'Kandidat CSV Padang Uji',
            'address' => 'Padang, Sumatera Barat',
            'description' => 'Kandidat CSV untuk pengujian daftar.',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'import_location_code' => '1371',
            'verification_status' => 'pending_review',
            'normalized_payload' => [
                'record_type' => 'padang_tea_planning_candidate',
                'coordinate_candidate' => ['review_status' => 'needs_manual_review'],
            ],
        ]);
        $candidate->forceFill([
            'revision_group_key' => (string) Str::uuid(),
            'revision_number' => 1,
            'revision_of_record_id' => null,
        ])->save();

        return $candidate;
    }

    private function createManualCandidate(User $submitter, string $recordKey): ExternalEvacuationRecord
    {
        $source = ExternalDataSource::query()->firstOrCreate(
            ['slug' => ExternalDataSource::MANUAL_ADMIN_SLUG],
            ['name' => 'Input Manual Admin SIGAP BENCANA', 'source_type' => 'manual', 'is_active' => true],
        );
        $candidate = ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'record_key' => $recordKey,
            'name' => 'Posko Manual '.$recordKey,
            'address' => 'Padang, Sumatera Barat',
            'description' => 'Kandidat manual untuk pengujian.',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'import_location_code' => '1371',
            'verification_status' => 'pending_review',
            'normalized_payload' => ['manual_submission' => [
                'action' => 'create',
                'category' => 'Gedung',
                'capacity' => 120,
                'facilities' => 'Air bersih',
                'contact' => ['person' => 'Petugas', 'phone' => null],
                'administrative_area' => ['district_code' => '1371', 'district_name' => 'Kota Padang', 'province_name' => 'Sumatera Barat'],
                'evidence' => ['source_name' => 'Peta jalur evakuasi Kota Padang', 'source_url' => null, 'source_document' => 'Tabel Identifikasi Kota Padang', 'source_page' => '1'],
            ]],
        ]);
        $candidate->forceFill([
            'submitted_by' => $submitter->id,
            'revision_group_key' => (string) Str::uuid(),
            'revision_number' => 1,
        ])->save();

        return $candidate;
    }

    /** @return array<string, mixed> */
    private function manualResubmissionPayload(): array
    {
        return [
            'submission_token' => '41383482-1e0d-4cca-90c0-59ae3c4e8de6',
            'name' => 'Posko Manual Uji',
            'category' => 'Gedung',
            'description' => 'Kandidat manual.',
            'address' => 'Padang, Sumatera Barat',
            'latitude' => -0.8964,
            'longitude' => 100.3555,
            'district_code' => '1371',
            'source_name' => 'Peta jalur evakuasi Kota Padang',
            'source_document' => 'Tabel Identifikasi Kota Padang',
        ];
    }
}
