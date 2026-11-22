<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_data_sync_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('external_data_source_id');
            $table->uuid('run_uuid')->unique('edsr_run_uuid_uq');
            $table->string('status', 16)->index('edsr_status_idx');
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('records_fetched')->default(0);
            $table->unsignedInteger('records_created')->default(0);
            $table->unsignedInteger('records_unchanged')->default(0);
            $table->unsignedInteger('records_conflicted')->default(0);
            $table->unsignedInteger('records_rejected')->default(0);
            $table->string('error_code', 64)->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->index(['external_data_source_id', 'started_at'], 'edsr_source_started_idx');
            $table->foreign('external_data_source_id', 'edsr_source_fk')
                ->references('id')->on('external_data_sources')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_data_sync_runs');
    }
};
