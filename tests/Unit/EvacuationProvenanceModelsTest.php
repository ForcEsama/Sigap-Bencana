<?php

namespace Tests\Unit;

use App\Models\EvacuationPost;
use App\Models\EvacuationPostReview;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class EvacuationProvenanceModelsTest extends TestCase
{
    public function test_models_define_the_expected_relationships_without_database_access(): void
    {
        $source = new ExternalDataSource;
        $record = new ExternalEvacuationRecord;
        $post = new EvacuationPost;
        $review = new EvacuationPostReview;

        $this->assertInstanceOf(HasMany::class, $source->evacuationRecords());
        $this->assertInstanceOf(BelongsTo::class, $record->source());
        $this->assertInstanceOf(BelongsTo::class, $record->evacuationPost());
        $this->assertInstanceOf(HasMany::class, $record->reviews());
        $this->assertInstanceOf(BelongsTo::class, $record->reviewer());
        $this->assertInstanceOf(BelongsTo::class, $record->submittedBy());
        $this->assertInstanceOf(BelongsTo::class, $record->revisionOf());
        $this->assertInstanceOf(HasMany::class, $record->revisions());
        $this->assertInstanceOf(BelongsTo::class, $record->proposalTargetEvacuationPost());
        $this->assertInstanceOf(HasMany::class, $post->proposalRecords());
        $this->assertInstanceOf(BelongsTo::class, $review->evacuationRecord());
        $this->assertInstanceOf(BelongsTo::class, $review->reviewer());
    }

    public function test_json_and_coordinate_casts_are_defined(): void
    {
        $source = new ExternalDataSource;
        $source->config = ['credential_reference' => 'services.provider'];

        $record = new ExternalEvacuationRecord;
        $record->normalized_payload = ['source' => 'csv', 'coordinates_verified' => false];
        $record->latitude = '-0.8215000';

        $review = new EvacuationPostReview;
        $review->changes_snapshot = ['name' => ['old' => 'A', 'new' => 'B']];

        $this->assertSame(['credential_reference' => 'services.provider'], $source->config);
        $this->assertSame(['source' => 'csv', 'coordinates_verified' => false], $record->normalized_payload);
        $this->assertSame(['name' => ['old' => 'A', 'new' => 'B']], $review->changes_snapshot);
        $this->assertSame('decimal:7', $record->getCasts()['latitude']);
    }

    public function test_candidate_can_remain_unlinked_and_pending_review(): void
    {
        $record = new ExternalEvacuationRecord([
            'external_data_source_id' => 1,
            'record_key' => 'padang:A1',
            'name' => 'TEA A1',
        ]);

        $this->assertNull($record->evacuation_post_id);
        $this->assertSame('pending_review', $record->verification_status);
    }

    public function test_identity_and_append_only_review_constraints_are_declared_in_migration(): void
    {
        $migration = file_get_contents(database_path('migrations/2026_11_20_120000_create_evacuation_provenance_foundation_tables.php'));

        $this->assertIsString($migration);
        $this->assertStringContainsString("unique(['external_data_source_id', 'record_key'], 'eer_source_record_uq')", $migration);
        $this->assertStringContainsString("unique('eds_slug_uq')", $migration);
        $this->assertStringContainsString("foreign('evacuation_post_id', 'eer_post_fk')", $migration);
        $this->assertStringContainsString("Schema::create('evacuation_post_reviews'", $migration);
    }

    public function test_revision_migration_keeps_server_controlled_fields_out_of_mass_assignment(): void
    {
        $migration = file_get_contents(database_path('migrations/2026_11_21_054825_add_revision_actor_fields_to_external_evacuation_records.php'));

        $this->assertIsString($migration);
        $this->assertStringContainsString("'eer_source_revision_uq'", $migration);
        $this->assertStringContainsString("'eer_revision_parent_fk'", $migration);
        $this->assertStringContainsString("'eer_proposal_target_fk'", $migration);
        $this->assertNotContains('submitted_by', (new ExternalEvacuationRecord)->getFillable());
        $this->assertNotContains('revision_of_record_id', (new ExternalEvacuationRecord)->getFillable());
        $this->assertNotContains('proposal_target_evacuation_post_id', (new ExternalEvacuationRecord)->getFillable());
    }
}
