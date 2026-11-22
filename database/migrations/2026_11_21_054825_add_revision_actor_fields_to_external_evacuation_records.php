<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_evacuation_records', function (Blueprint $table): void {
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->unsignedBigInteger('revision_of_record_id')->nullable();
            $table->char('revision_group_key', 36)->nullable();
            $table->unsignedSmallInteger('revision_number')->nullable();
            $table->unsignedBigInteger('proposal_target_evacuation_post_id')->nullable();

            $table->index('submitted_by', 'eer_submitter_idx');
            $table->index('revision_of_record_id', 'eer_revision_parent_idx');
            $table->index('proposal_target_evacuation_post_id', 'eer_proposal_target_idx');
            $table->unique(
                ['external_data_source_id', 'revision_group_key', 'revision_number'],
                'eer_source_revision_uq',
            );

            $table->foreign('submitted_by', 'eer_submitter_fk')
                ->references('id')->on('users')->nullOnDelete();
            $table->foreign('revision_of_record_id', 'eer_revision_parent_fk')
                ->references('id')->on('external_evacuation_records')->restrictOnDelete();
            $table->foreign('proposal_target_evacuation_post_id', 'eer_proposal_target_fk')
                ->references('id')->on('evacuation_posts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('external_evacuation_records', function (Blueprint $table): void {
            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->dropForeign(['proposal_target_evacuation_post_id']);
                $table->dropForeign(['revision_of_record_id']);
                $table->dropForeign(['submitted_by']);
            } else {
                $table->dropForeign('eer_proposal_target_fk');
                $table->dropForeign('eer_revision_parent_fk');
                $table->dropForeign('eer_submitter_fk');
            }
        });

        Schema::table('external_evacuation_records', function (Blueprint $table): void {
            $table->dropUnique('eer_source_revision_uq');
            $table->dropIndex('eer_proposal_target_idx');
            $table->dropIndex('eer_revision_parent_idx');
            $table->dropIndex('eer_submitter_idx');
        });

        Schema::table('external_evacuation_records', function (Blueprint $table): void {
            $table->dropColumn([
                'proposal_target_evacuation_post_id',
                'revision_number',
                'revision_group_key',
                'revision_of_record_id',
                'submitted_by',
            ]);
        });
    }
};
