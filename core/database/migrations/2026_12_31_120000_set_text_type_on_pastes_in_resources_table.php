<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pastes sent through the API used to be stored as generic files, so their page
 * offered a download instead of the text. Uploaded text files always had the
 * right type.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('resources')
            ->where('type', 'FILE')
            ->whereLike('mime', 'text/%')
            ->update(['type' => 'TEXT']);
    }

    public function down(): void
    {
        // The wrong type is not worth restoring.
    }
};
