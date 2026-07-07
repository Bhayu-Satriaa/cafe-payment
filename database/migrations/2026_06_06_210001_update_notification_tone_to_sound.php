<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Remap all existing tone values to 'sound' (or keep 'none')
        DB::table('users')
            ->whereNotIn('notification_tone', ['none'])
            ->update(['notification_tone' => 'sound']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('notification_tone')->default('sound')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('notification_tone')->default('ding')->change();
        });
    }
};
