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
        if (! Schema::hasColumn('evacuation_posts', 'category')) {
            Schema::table('evacuation_posts', function (Blueprint $table): void {
                $table->string('category', 100)->nullable()->after('name');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('evacuation_posts', 'category')) {
            Schema::table('evacuation_posts', function (Blueprint $table): void {
                $table->dropColumn('category');
            });
        }
    }
};
