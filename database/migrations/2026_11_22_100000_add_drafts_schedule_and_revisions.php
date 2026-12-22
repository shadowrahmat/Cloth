<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CMS workflow:
 * - homepage sections get an unpublished draft and an optional on/off schedule
 * - content_revisions keeps earlier versions of the homepage, site customize,
 *   pages and blog posts so they can be restored
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->json('draft')->nullable()->after('content');      // {content, is_active, starts_at, ends_at}
            $table->timestamp('starts_at')->nullable()->after('is_active');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
        });

        Schema::create('content_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->index();                       // homepage | appearance | page:{id} | blog:{id}
            $table->json('data');
            $table->string('label', 160)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_revisions');
        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->dropColumn(['draft', 'starts_at', 'ends_at']);
        });
    }
};
