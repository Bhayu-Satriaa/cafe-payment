<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->enum('sugar_level', ['normal', 'less', 'no_sugar'])->nullable()->after('price');
            $table->enum('temperature', ['hot', 'cold'])->nullable()->after('sugar_level');
            $table->text('item_notes')->nullable()->after('temperature');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['sugar_level', 'temperature', 'item_notes']);
        });
    }
};
