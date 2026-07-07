<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cafe_address', 300)->nullable()->after('cafe_logo');
            $table->string('cafe_wifi', 100)->nullable()->after('cafe_address');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['cafe_address', 'cafe_wifi']);
        });
    }
};
