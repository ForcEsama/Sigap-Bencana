<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_data_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 100)->unique('eds_slug_uq');
            $table->string('source_type', 30)->index('eds_type_idx');
            $table->string('provider_name', 255)->nullable();
            $table->string('base_url', 2048)->nullable();
            $table->string('attribution', 500)->nullable();
            $table->string('license_name', 255)->nullable();
            $table->string('owner_name', 255)->nullable();
            $table->boolean('is_active')->default(true)->index('eds_active_idx');
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('external_evacuation_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('external_data_source_id');
            $table->unsignedBigInteger('evacuation_post_id')->nullable();
            $table->string('external_record_id', 191)->nullable();
            $table->char('import_file_checksum', 64)->nullable();
            $table->string('import_location_code', 50)->nullable();
            $table->string('record_key', 191);
            $table->string('name', 255);
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('normalized_payload')->nullable();
            $table->timestamp('source_observed_at')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('verification_status', 24)->default('pending_review')->index('eer_status_idx');
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();

            $table->unique(['external_data_source_id', 'record_key'], 'eer_source_record_uq');
            $table->index(['import_file_checksum', 'import_location_code'], 'eer_import_identity_idx');
            $table->index('evacuation_post_id', 'eer_post_idx');
            $table->foreign('external_data_source_id', 'eer_source_fk')
                ->references('id')->on('external_data_sources')->restrictOnDelete();
            $table->foreign('evacuation_post_id', 'eer_post_fk')
                ->references('id')->on('evacuation_posts')->nullOnDelete();
            $table->foreign('reviewed_by', 'eer_reviewer_fk')
                ->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('evacuation_post_reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('external_evacuation_record_id');
            $table->unsignedBigInteger('reviewer_id');
            $table->string('decision', 24);
            $table->text('reason')->nullable();
            $table->json('changes_snapshot')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['external_evacuation_record_id', 'reviewed_at'], 'epr_record_reviewed_idx');
            $table->foreign('external_evacuation_record_id', 'epr_record_fk')
                ->references('id')->on('external_evacuation_records')->restrictOnDelete();
            $table->foreign('reviewer_id', 'epr_reviewer_fk')
                ->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evacuation_post_reviews');
        Schema::dropIfExists('external_evacuation_records');
        Schema::dropIfExists('external_data_sources');
    }
};
