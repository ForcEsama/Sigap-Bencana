<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evacuation_post_operational_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evacuation_post_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action_type', 40);
            $table->json('before_values');
            $table->json('after_values');
            $table->text('reason')->nullable();
            $table->string('source_channel', 32)->nullable();
            $table->unsignedBigInteger('source_proposal_record_id')->nullable();
            $table->uuid('request_uuid')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['evacuation_post_id', 'occurred_at'], 'eps_event_post_time_idx');
            $table->index(['actor_id', 'occurred_at'], 'eps_event_actor_time_idx');
            $table->unique('request_uuid', 'eps_event_request_uuid_uq');

            $table->foreign('evacuation_post_id', 'eps_event_post_fk')
                ->references('id')->on('evacuation_posts')->restrictOnDelete();
            $table->foreign('actor_id', 'eps_event_actor_fk')
                ->references('id')->on('users')->nullOnDelete();
            $table->foreign('source_proposal_record_id', 'eps_event_proposal_fk')
                ->references('id')->on('external_evacuation_records')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Operational audit history is append-only and cannot be rolled back safely.');
    }
};
