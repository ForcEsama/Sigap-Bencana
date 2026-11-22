<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostOperationalEvent;
use App\Models\EvacuationPostReview;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use App\Services\AdministrativeLocationResolver;
use App\Services\PadangTeaCsvCandidateImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadangTeaCsvCandidateImporterTest extends TestCase
{
    use RefreshDatabase;

    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_preview_summarizes_proposed_changes_without_writing_candidates_or_sources(): void
    {
        $result = $this->importer()->preview(...$this->sourcePaths());

        $this->assertSame(12, $result['locations']);
        $this->assertSame(12, $result['planned_created']);
        $this->assertSame(0, $result['planned_revised']);
        $this->assertSame(0, $result['unchanged']);
        $this->assertDatabaseCount('external_data_sources', 0);
        $this->assertDatabaseCount('external_evacuation_records', 0);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_preview_marks_identical_imports_unchanged_without_creating_more_records(): void
    {
        $paths = $this->sourcePaths();
        $importer = $this->importer();
        $importer->import(...$paths);

        $result = $importer->preview(...$paths);

        $this->assertSame(0, $result['planned_created']);
        $this->assertSame(0, $result['planned_revised']);
        $this->assertSame(12, $result['unchanged']);
        $this->assertDatabaseCount('external_data_sources', 1);
        $this->assertDatabaseCount('external_evacuation_records', 12);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_import_reconciles_twelve_locations_as_pending_candidates_only(): void
    {
        $result = $this->importer()->import(...$this->sourcePaths());

        $this->assertSame(12, $result['created']);
        $this->assertSame(0, $result['revised']);
        $this->assertSame(0, $result['unchanged']);
        $this->assertDatabaseCount('external_evacuation_records', 12);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_metadata', 0);

        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $this->assertSame('pending_review', $candidate->verification_status);
        $this->assertNull($candidate->evacuation_post_id);
        $this->assertNull($candidate->proposal_target_evacuation_post_id);
        $this->assertNull($candidate->submitted_by);
        $this->assertSame('-0.8215000', (string) $candidate->latitude);
        $this->assertSame('100.3365000', (string) $candidate->longitude);
        $this->assertSame(
            'manual_visual_digitization_from_geographic_graticule',
            data_get($candidate->normalized_payload, 'coordinate_candidate.method'),
        );
        $this->assertSame('needs_manual_review', data_get($candidate->normalized_payload, 'coordinate_candidate.review_status'));
        $this->assertSame('22919', data_get($candidate->normalized_payload, 'planning_recommendation.capacity_value'));
        $this->assertSame(
            'planning_recommendation_not_operational_capacity',
            data_get($candidate->normalized_payload, 'planning_recommendation.capacity_semantics'),
        );
        $this->assertNull(data_get($candidate->normalized_payload, 'operational_capacity'));
        $this->assertSame(PadangTeaCsvCandidateImporter::SOURCE_SLUG, $candidate->source->slug);
        $this->assertFalse($candidate->source->is_active);
        $this->assertSame(1, $candidate->revision_number);
        $this->assertNull($candidate->revision_of_record_id);
        $this->assertNotEmpty($candidate->revision_group_key);
        $this->assertSame(64, strlen($candidate->import_file_checksum));
        $this->assertSame($candidate->import_file_checksum, data_get($candidate->normalized_payload, 'combined_files_sha256'));
        $this->assertDatabaseCount('evacuation_post_reviews', 0);
        $this->assertSame(0, EvacuationPost::query()->publiclyAvailable()->count());
    }

    public function test_identical_file_pair_is_idempotent_without_mutating_candidates(): void
    {
        $importer = $this->importer();
        $paths = $this->sourcePaths();
        $importer->import(...$paths);
        $before = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $payloadBefore = $before->normalized_payload;
        $checksumBefore = $before->import_file_checksum;

        $result = $importer->import(...$paths);

        $this->assertSame(0, $result['created']);
        $this->assertSame(0, $result['revised']);
        $this->assertSame(12, $result['unchanged']);
        $this->assertDatabaseCount('external_evacuation_records', 12);
        $this->assertSame($payloadBefore, $before->fresh()->normalized_payload);
        $this->assertSame($checksumBefore, $before->fresh()->import_file_checksum);
    }

    public function test_changed_file_pair_creates_child_versions_without_overwriting_previous_candidates(): void
    {
        $importer = $this->importer();
        $paths = $this->sourcePaths();
        $importer->import(...$paths);
        $parent = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $parentPayload = $parent->normalized_payload;
        $changedDraft = str_replace('22919', '23000', file_get_contents($paths[0]));
        $changedPaths = $this->temporaryPair($changedDraft, file_get_contents($paths[1]));

        $result = $importer->import(...$changedPaths);

        $child = ExternalEvacuationRecord::query()->where('revision_of_record_id', $parent->getKey())->firstOrFail();
        $this->assertSame(12, $result['revised']);
        $this->assertSame(2, $child->revision_number);
        $this->assertSame($parent->revision_group_key, $child->revision_group_key);
        $this->assertSame('pending_review', $child->verification_status);
        $this->assertNull($child->evacuation_post_id);
        $this->assertNull($child->proposal_target_evacuation_post_id);
        $this->assertSame($parentPayload, $parent->fresh()->normalized_payload);
        $this->assertSame('22919', data_get($parent->normalized_payload, 'planning_recommendation.capacity_value'));
        $this->assertSame('23000', data_get($child->normalized_payload, 'planning_recommendation.capacity_value'));
        $this->assertDatabaseCount('external_evacuation_records', 24);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_importer_does_not_extend_a_revision_group_already_linked_to_an_operational_post(): void
    {
        $this->importer()->import(...$this->sourcePaths());
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $post = EvacuationPost::query()->create([
            'name' => $candidate->name,
            'address' => $candidate->address,
            'latitude' => $candidate->latitude,
            'longitude' => $candidate->longitude,
            'status' => 'inactive',
        ]);
        $candidate->forceFill([
            'evacuation_post_id' => $post->getKey(),
            'verification_status' => 'verified',
        ])->save();
        $changedPaths = $this->temporaryPair(
            str_replace('22919', '23000', file_get_contents($this->sourcePaths()[0])),
            file_get_contents($this->sourcePaths()[1]),
        );

        $result = $this->importer()->import(...$changedPaths);

        $this->assertSame(0, ExternalEvacuationRecord::query()->where('revision_of_record_id', $candidate->getKey())->count());
        $this->assertSame(1, collect($result['conflicts'])->where('location_code', 'A1')->count());
        $this->assertSame('verified', $candidate->fresh()->verification_status);
        $this->assertSame($post->getKey(), $candidate->fresh()->evacuation_post_id);
        $this->assertDatabaseCount('evacuation_posts', 1);
    }

    public function test_location_without_coordinates_is_still_imported_for_review(): void
    {
        $paths = $this->sourcePaths();
        $coordinates = str_replace('-0.821500,100.336500', ', ', file_get_contents($paths[1]));
        $changedPaths = $this->temporaryPair(file_get_contents($paths[0]), $coordinates);

        $this->importer()->import(...$changedPaths);

        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $this->assertNull($candidate->latitude);
        $this->assertNull($candidate->longitude);
        $this->assertSame('pending_review', $candidate->verification_status);
        $this->assertSame('not_available', data_get($candidate->normalized_payload, 'coordinate_candidate.review_status'));
        $this->assertDatabaseCount('external_evacuation_records', 12);
    }

    public function test_orphan_coordinate_code_is_reported_and_not_matched_by_name(): void
    {
        $paths = $this->sourcePaths();
        $coordinates = file_get_contents($paths[1]);
        $coordinates = preg_replace('/(?m)^planning_destination,A1,/', 'planning_destination,Z9,', $coordinates, 1);
        $changedPaths = $this->temporaryPair(file_get_contents($paths[0]), $coordinates);

        $result = $this->importer()->import(...$changedPaths);
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();

        $this->assertSame(['Z9'], $result['orphan_coordinate_codes']);
        $this->assertNull($candidate->latitude);
        $this->assertSame('not_available', data_get($candidate->normalized_payload, 'coordinate_candidate.review_status'));
    }

    public function test_duplicate_draft_code_is_excluded_and_conflicting_coordinates_are_not_attached(): void
    {
        $paths = $this->sourcePaths();
        $draftContent = file_get_contents($paths[0]);
        $firstDataRow = explode("\n", trim($draftContent))[1];
        $coordinatesContent = file_get_contents($paths[1]);
        $firstCoordinateRow = explode("\n", trim($coordinatesContent))[1];
        $changedPaths = $this->temporaryPair(
            $draftContent.PHP_EOL.$firstDataRow.PHP_EOL,
            $coordinatesContent.PHP_EOL.$firstCoordinateRow.PHP_EOL,
        );

        $result = $this->importer()->import(...$changedPaths);

        $this->assertContains('A1', $result['duplicate_draft_codes']);
        $this->assertContains('A1', $result['duplicate_coordinate_codes']);
        $this->assertDatabaseMissing('external_evacuation_records', ['import_location_code' => 'A1']);
        $this->assertDatabaseCount('external_evacuation_records', 11);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_changed_import_does_not_extend_an_unversioned_existing_candidate(): void
    {
        $importer = $this->importer();
        $paths = $this->sourcePaths();
        $importer->import(...$paths);
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $candidate->forceFill(['revision_group_key' => null, 'revision_number' => null])->save();
        $changedPaths = $this->temporaryPair(
            str_replace('22919', '23000', file_get_contents($paths[0])),
            file_get_contents($paths[1]),
        );

        $result = $importer->import(...$changedPaths);

        $this->assertSame(11, $result['revised']);
        $this->assertSame(1, collect($result['conflicts'])->where('location_code', 'A1')->count());
        $this->assertDatabaseCount('external_evacuation_records', 23);
        $this->assertSame('pending_review', $candidate->fresh()->verification_status);
    }

    public function test_admin_candidate_detail_explains_preliminary_coordinates_and_planning_capacity(): void
    {
        $this->importer()->import(...$this->sourcePaths());
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('operational.evacuation-candidates.show', $candidate))
            ->assertOk()
            ->assertSee('Kandidat perencanaan TEA Padang')
            ->assertSee('Koordinat digitasi visual belum terverifikasi')
            ->assertSee('Kapasitas rekomendasi (bukan kapasitas operasional)')
            ->assertSee('manual_visual_digitization_from_geographic_graticule')
            ->assertSee('EVACUATION_PADANG_PDF_DRAFT.csv');
    }

    public function test_csv_candidate_approval_is_blocked_until_coordinate_verification_is_auditable(): void
    {
        $this->importer()->import(...$this->sourcePaths());
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('operational.evacuation-candidates.show', $candidate))
            ->assertOk()
            ->assertSee('Rantai revisi CSV')
            ->assertSee('Head terbaru')
            ->assertSee('Proses impor sistem (tanpa akun pengaju)')
            ->assertSee('Persetujuan ditahan')
            ->assertSee('Catat verifikasi koordinat')
            ->assertDontSee('Simpan persetujuan');

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertStatus(409)
            ->assertSee('needs_manual_review');

        $this->assertSame('pending_review', $candidate->fresh()->verification_status);
        $this->assertNull($candidate->fresh()->evacuation_post_id);
        $this->assertDatabaseCount('evacuation_posts', 0);
        $this->assertDatabaseCount('evacuation_post_reviews', 0);

        $candidate->forceFill([
            'normalized_payload' => array_replace_recursive(
                $candidate->normalized_payload,
                ['coordinate_candidate' => ['review_status' => 'verified']],
            ),
        ])->save();

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertStatus(409)
            ->assertSee('bukti verifikasi koordinat');

        $this->assertNull($candidate->fresh()->evacuation_post_id);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_csv_coordinate_verification_requires_active_admin_evidence_and_unchanged_coordinates(): void
    {
        $this->importer()->import(...$this->sourcePaths());
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $fingerprint = $this->coordinateFingerprint($candidate);
        $citizen = User::factory()->create(['role' => 'masyarakat', 'is_active' => true]);
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($citizen)
            ->post(route('operational.evacuation-candidates.verify-coordinates', $candidate), [
                'evidence_reference' => 'https://example.test/map',
                'confirm_coordinates' => '1',
                'coordinate_fingerprint' => $fingerprint,
            ])
            ->assertForbidden();

        $this->actingAs($inactiveAdmin)
            ->post(route('operational.evacuation-candidates.verify-coordinates', $candidate), [
                'evidence_reference' => 'https://example.test/map',
                'confirm_coordinates' => '1',
                'coordinate_fingerprint' => $fingerprint,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('operational.evacuation-candidates.show', $candidate))
            ->post(route('operational.evacuation-candidates.verify-coordinates', $candidate), [
                'evidence_reference' => 'short',
                'confirm_coordinates' => '1',
                'coordinate_fingerprint' => $fingerprint,
            ])
            ->assertSessionHasErrors('evidence_reference');

        $this->post(route('operational.evacuation-candidates.verify-coordinates', $candidate), [
            'evidence_reference' => 'Peta resmi daerah, lembar 4, titik A1 diperiksa',
            'confirm_coordinates' => '1',
            'coordinate_fingerprint' => str_repeat('0', 64),
        ])->assertStatus(409);

        $this->assertDatabaseCount('evacuation_post_reviews', 0);
        $this->assertDatabaseCount('evacuation_posts', 0);

        $this->post(route('operational.evacuation-candidates.verify-coordinates', $candidate), [
            'evidence_reference' => 'Peta resmi daerah, lembar 4, titik A1 diperiksa',
            'confirm_coordinates' => '1',
            'coordinate_fingerprint' => $fingerprint,
        ])->assertRedirect(route('operational.evacuation-candidates.show', $candidate));

        $review = $candidate->reviews()->where('decision', EvacuationPostReview::DECISION_COORDINATES_VERIFIED)->firstOrFail();
        $freshCandidate = $candidate->fresh();
        $this->assertSame($admin->getKey(), $review->reviewer_id);
        $this->assertNotNull($review->reviewed_at);
        $this->assertSame('-0.8215000', data_get($review->changes_snapshot, 'latitude'));
        $this->assertSame('100.3365000', data_get($review->changes_snapshot, 'longitude'));
        $this->assertSame($fingerprint, data_get($review->changes_snapshot, 'coordinates_sha256'));
        $this->assertSame('Peta resmi daerah, lembar 4, titik A1 diperiksa', data_get($review->changes_snapshot, 'evidence_reference'));
        $this->assertSame('verified', data_get($freshCandidate->normalized_payload, 'coordinate_candidate.review_status'));
        $this->assertSame('-0.8215000', (string) $freshCandidate->latitude);
        $this->assertSame('100.3365000', (string) $freshCandidate->longitude);
        $this->assertSame('pending_review', $freshCandidate->verification_status);
        $this->assertNull($freshCandidate->evacuation_post_id);
        $this->assertDatabaseCount('evacuation_posts', 0);
    }

    public function test_verified_csv_candidate_approval_creates_inactive_post_without_planning_capacity(): void
    {
        $this->importer()->import(...$this->sourcePaths());
        $candidate = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->post(route('operational.evacuation-candidates.verify-coordinates', $candidate), [
            'evidence_reference' => 'Peta resmi daerah, lembar 4, titik A1 diperiksa',
            'confirm_coordinates' => '1',
            'coordinate_fingerprint' => $this->coordinateFingerprint($candidate),
        ])->assertRedirect();

        $this->mock(AdministrativeLocationResolver::class)
            ->shouldReceive('resolve')
            ->once()
            ->andReturn([
                'status' => 'matched',
                'district' => ['code' => '1371', 'name' => 'KOTA PADANG'],
                'province' => ['name' => 'SUMATERA BARAT'],
                'source' => 'Test fixture only',
                'boundary_match' => 'inside',
            ]);

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertRedirect(route('operational.evacuation-candidates.show', $candidate));

        $post = EvacuationPost::query()->firstOrFail();
        $this->assertSame('inactive', $post->status);
        $this->assertNull($post->capacity);
        $this->assertSame('verified', $candidate->fresh()->verification_status);
        $this->assertSame($post->getKey(), $candidate->fresh()->evacuation_post_id);
        $this->assertDatabaseHas('evacuation_post_reviews', [
            'external_evacuation_record_id' => $candidate->getKey(),
            'reviewer_id' => $admin->getKey(),
            'decision' => EvacuationPostReview::DECISION_APPROVED,
        ]);
        $this->assertDatabaseCount('evacuation_posts', 1);
        $this->getJson('/api/v1/evacuation-posts')->assertOk()->assertJsonPath('data', []);

        $this->patch(route('operational.evacuation-posts.status', $post), [
            'status' => 'active',
            'reason' => 'Lokasi dibuka setelah pemeriksaan operasional.',
            'request_uuid' => '7144e548-c717-437b-80de-c04167a2bd71',
        ])->assertRedirect(route('operational.evacuation-posts.index'));

        $this->assertSame('active', $post->fresh()->status);
        $this->assertDatabaseHas('evacuation_post_operational_events', [
            'evacuation_post_id' => $post->getKey(),
            'actor_id' => $admin->getKey(),
            'action_type' => EvacuationPostOperationalEvent::ACTION_STATUS_CHANGED,
            'reason' => 'Lokasi dibuka setelah pemeriksaan operasional.',
        ]);
        $this->getJson('/api/v1/evacuation-posts')->assertOk()->assertJsonPath('data.0.id', $post->id);

        $this->post(route('operational.evacuation-candidates.approve', $candidate), ['target' => 'new'])
            ->assertStatus(409);
        $this->assertDatabaseCount('evacuation_posts', 1);
    }

    public function test_csv_revision_chain_blocks_superseded_decisions_and_records_head_reviewer(): void
    {
        $this->importer()->import(...$this->sourcePaths());
        $parent = ExternalEvacuationRecord::query()->where('import_location_code', 'A1')->firstOrFail();
        $parentPayload = $parent->normalized_payload;
        $paths = $this->sourcePaths();
        $changedPaths = $this->temporaryPair(
            str_replace('22919', '23000', file_get_contents($paths[0])),
            file_get_contents($paths[1]),
        );
        $this->importer()->import(...$changedPaths);

        $child = ExternalEvacuationRecord::query()
            ->where('revision_of_record_id', $parent->getKey())
            ->firstOrFail();
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($reviewer)
            ->get(route('operational.evacuation-candidates.index'))
            ->assertOk()
            ->assertSee('CSV · v1')
            ->assertSee('Versi superseded')
            ->assertSee('Head terbaru');

        $this->post(route('operational.evacuation-candidates.approve', $parent), ['target' => 'new'])
            ->assertStatus(409)
            ->assertSee('Versi lama CSV');

        $this->post(route('operational.evacuation-candidates.approve', $child), ['target' => 'new'])
            ->assertStatus(409)
            ->assertSee('needs_manual_review');

        $this->actingAs($reviewer)
            ->post(route('operational.evacuation-candidates.decision', $parent), [
                'decision' => EvacuationPostReview::DECISION_REJECTED,
                'reason' => 'Keputusan versi lama harus ditolak.',
            ])
            ->assertStatus(409)
            ->assertSee('Versi lama CSV');

        $this->assertSame($parentPayload, $parent->fresh()->normalized_payload);
        $this->assertSame('pending_review', $parent->fresh()->verification_status);
        $this->assertDatabaseMissing('evacuation_post_reviews', [
            'external_evacuation_record_id' => $parent->getKey(),
        ]);

        $this->post(route('operational.evacuation-candidates.decision', $child), [
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Pastikan sumber koordinat dapat diverifikasi.',
        ])->assertRedirect(route('operational.evacuation-candidates.show', $child));

        $this->assertDatabaseHas('external_evacuation_records', [
            'id' => $child->getKey(),
            'verification_status' => 'needs_revision',
            'reviewed_by' => $reviewer->getKey(),
        ]);
        $this->assertDatabaseHas('evacuation_post_reviews', [
            'external_evacuation_record_id' => $child->getKey(),
            'reviewer_id' => $reviewer->getKey(),
            'decision' => EvacuationPostReview::DECISION_NEEDS_REVISION,
            'reason' => 'Pastikan sumber koordinat dapat diverifikasi.',
        ]);
        $this->assertSame($parentPayload, $parent->fresh()->normalized_payload);
        $this->assertDatabaseCount('evacuation_posts', 0);

        $this->get(route('operational.evacuation-candidates.show', $parent))
            ->assertOk()
            ->assertSee('Superseded · hanya riwayat')
            ->assertSee('Versi 1')
            ->assertSee('Versi 2')
            ->assertSee('Riwayat keputusan versi ini');
    }

    private function importer(): PadangTeaCsvCandidateImporter
    {
        return app(PadangTeaCsvCandidateImporter::class);
    }

    private function coordinateFingerprint(ExternalEvacuationRecord $candidate): string
    {
        return hash('sha256', number_format((float) $candidate->latitude, 7, '.', '')
            ."\n".number_format((float) $candidate->longitude, 7, '.', ''));
    }

    /** @return array{string, string} */
    private function sourcePaths(): array
    {
        return [
            base_path('docs/EVACUATION_PADANG_PDF_DRAFT.csv'),
            base_path('docs/EVACUATION_PADANG_COORDINATES_PRELIMINARY.csv'),
        ];
    }

    /** @return array{string, string} */
    private function temporaryPair(string|false $draft, string|false $coordinates): array
    {
        $this->assertIsString($draft);
        $this->assertIsString($coordinates);

        $draftPath = tempnam(sys_get_temp_dir(), 'padang-draft-');
        $coordinatesPath = tempnam(sys_get_temp_dir(), 'padang-coords-');
        $this->assertNotFalse($draftPath);
        $this->assertNotFalse($coordinatesPath);
        file_put_contents($draftPath, $draft);
        file_put_contents($coordinatesPath, $coordinates);
        $this->temporaryFiles[] = $draftPath;
        $this->temporaryFiles[] = $coordinatesPath;

        return [$draftPath, $coordinatesPath];
    }
}
