<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('early_warning_affected_districts')) {
            Schema::create('early_warning_affected_districts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('early_warning_id');
                $table->string('district_code', 6);
                $table->string('district_name')->nullable();
                $table->string('province_name')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('early_warning_affected_districts', 'early_warning_id')) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->unsignedBigInteger('early_warning_id');
            });
        }

        if (! Schema::hasColumn('early_warning_affected_districts', 'district_code')) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->string('district_code', 6);
            });
        }

        if (! Schema::hasColumn('early_warning_affected_districts', 'district_name')) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->string('district_name')->nullable();
            });
        }

        if (! Schema::hasColumn('early_warning_affected_districts', 'province_name')) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->string('province_name')->nullable();
            });
        }

        if (! Schema::hasIndex('early_warning_affected_districts', ['early_warning_id', 'district_code'], 'unique')) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->unique(['early_warning_id', 'district_code'], 'ewad_warning_district_unique');
            });
        }

        if (! Schema::hasIndex('early_warning_affected_districts', 'district_code')) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->index('district_code', 'ewad_district_code_index');
            });
        }

        if (! Schema::hasForeignKey('early_warning_affected_districts', ['early_warning_id'])) {
            Schema::table('early_warning_affected_districts', function (Blueprint $table) {
                $table->foreign('early_warning_id', 'ewad_warning_fk')
                    ->references('id')
                    ->on('early_warnings')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('early_warning_affected_districts');
    }
};
