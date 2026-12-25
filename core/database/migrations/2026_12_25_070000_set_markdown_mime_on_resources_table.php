<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Markdown used to be stored with the type detected from its bytes, which is
 * plain text. The preview now picks its renderer from the stored type.
 */
return new class extends Migration
{
    private const EXTENSIONS = ['md', 'markdown', 'mdown', 'mkd'];

    public function up(): void
    {
        DB::table('resources')
            ->whereIn('extension', self::EXTENSIONS)
            ->whereLike('mime', 'text/%')
            ->update(['mime' => 'text/markdown']);
    }

    public function down(): void
    {
        DB::table('resources')->where('mime', 'text/markdown')->update(['mime' => 'text/plain']);
    }
};
