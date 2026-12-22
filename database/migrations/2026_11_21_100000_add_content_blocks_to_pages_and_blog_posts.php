<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pages and blog posts are edited as blocks (heading, text, image, button…).
 * `content` stays as the plain-text version for search and older screens;
 * pages without blocks are converted from their text when read.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'blog_posts'] as $table) {
            if (! Schema::hasColumn($table, 'blocks')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->json('blocks')->nullable()->after('content');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['pages', 'blog_posts'] as $table) {
            if (Schema::hasColumn($table, 'blocks')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('blocks'));
            }
        }
    }
};
