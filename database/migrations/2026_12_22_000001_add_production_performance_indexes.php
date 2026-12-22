<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'products_status_created_idx');
            $table->index(['status', 'is_bestseller'], 'products_status_bestseller_idx');
            $table->index(['status', 'is_new'], 'products_status_new_idx');
            $table->index(['category_id', 'status'], 'products_category_status_idx');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->index(['product_id', 'is_active'], 'product_variants_product_active_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['order_number', 'customer_email'], 'orders_track_lookup_idx');
            $table->index(['order_status', 'created_at'], 'orders_status_created_idx');
        });

        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->index(['is_active', 'display_order'], 'homepage_sections_active_order_idx');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_created_idx');
            $table->dropIndex('products_status_bestseller_idx');
            $table->dropIndex('products_status_new_idx');
            $table->dropIndex('products_category_status_idx');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex('product_variants_product_active_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_track_lookup_idx');
            $table->dropIndex('orders_status_created_idx');
        });

        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->dropIndex('homepage_sections_active_order_idx');
        });
    }
};
