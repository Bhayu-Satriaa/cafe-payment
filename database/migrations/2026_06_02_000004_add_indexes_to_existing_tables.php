<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orders
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status');
            $table->index('payment_status');
            $table->index('created_at');
            $table->index(['table_id', 'status']);
            $table->index(['payment_method', 'payment_status']);
        });

        // Order items
        Schema::table('order_items', function (Blueprint $table) {
            $table->index('menu_id');
        });

        // Add-ons
        Schema::table('add_ons', function (Blueprint $table) {
            $table->index('category');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        // On MySQL, dropping the composite index ['table_id', 'status'] will fail because MySQL silently
        // dropped the automatic foreign key index on table_id when the composite index was added.
        // We must recreate the index on table_id first before dropping the composite index.
        if (\DB::getDriverName() !== 'sqlite') {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('table_id');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['table_id', 'status']);
            $table->dropIndex(['payment_method', 'payment_status']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['menu_id']);
        });

        Schema::table('add_ons', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['is_available']);
        });
    }
};
