<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme_color')->default('amber')->after('notification_tone');
            $table->string('timezone')->default('Asia/Jakarta')->after('theme_color');
            $table->string('open_time', 5)->nullable()->after('timezone');
            $table->string('close_time', 5)->nullable()->after('open_time');
            $table->unsignedSmallInteger('qris_timeout')->default(30)->after('close_time');
            $table->unsignedSmallInteger('cash_timeout')->default(0)->after('qris_timeout');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['theme_color', 'timezone', 'open_time', 'close_time', 'qris_timeout', 'cash_timeout']);
        });
    }
};
