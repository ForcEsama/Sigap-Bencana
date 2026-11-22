<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evacuation_post_metadata', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evacuation_post_id')->unique();
            $table->string('district_code', 20)->index();
            $table->string('district_name', 120);
            $table->string('province_name', 120);
            $table->string('source_name', 255);
            $table->string('source_url', 2048)->nullable();
            $table->string('source_document', 255)->nullable();
            $table->string('source_page', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evacuation_post_metadata');
    }
};
