<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'landing_subline')) {
                $table->string('landing_subline', 120)->nullable()->after('landing_description');
            }
            if (!Schema::hasColumn('users', 'landing_quote')) {
                $table->string('landing_quote', 120)->nullable()->after('landing_subline');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['landing_subline', 'landing_quote']);
        });
    }
};
