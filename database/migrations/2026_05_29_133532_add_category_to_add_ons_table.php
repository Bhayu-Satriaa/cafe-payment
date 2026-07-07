<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('add_ons', function (Blueprint $table) {
            $table->string('category')->nullable()->after('name');
        });

        // Seed categories
        DB::table('add_ons')->where('name', 'Es Batu')->update(['category' => 'drinks']);
        DB::table('add_ons')->where('name', 'Extra Shot')->update(['category' => 'drinks']);
        DB::table('add_ons')->where('name', 'Whipped Cream')->update(['category' => 'drinks']);
        DB::table('add_ons')->where('name', 'Cheese Topping')->update(['category' => 'food']);
        DB::table('add_ons')->where('name', 'Extra Cheese')->update(['category' => 'food']);
        DB::table('add_ons')->where('name', 'Saus')->update(['category' => 'food']);
    }

    public function down(): void
    {
        Schema::table('add_ons', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
