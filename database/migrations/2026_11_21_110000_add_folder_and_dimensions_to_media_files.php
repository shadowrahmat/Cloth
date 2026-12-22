<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Media library folders, and image width/height (filled on upload). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            if (! Schema::hasColumn('media_files', 'folder')) {
                $table->string('folder', 100)->nullable()->index()->after('path');
            }
            if (! Schema::hasColumn('media_files', 'width')) {
                $table->unsignedInteger('width')->nullable()->after('size');
                $table->unsignedInteger('height')->nullable()->after('width');
            }
        });
    }

    public function down(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            foreach (['folder', 'width', 'height'] as $col) {
                if (Schema::hasColumn('media_files', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
