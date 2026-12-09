<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the table to the spatie/laravel-activitylog v5 schema. No data is moved:
 * the app never logs model attribute changes, so `properties` holds no
 * `attributes`/`old` keys for `attribute_changes` to take over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->json('attribute_changes')->nullable()->after('causer_id');
            $table->dropColumn('batch_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->uuid('batch_uuid')->nullable()->after('properties');
            $table->dropColumn('attribute_changes');
        });
    }
};
