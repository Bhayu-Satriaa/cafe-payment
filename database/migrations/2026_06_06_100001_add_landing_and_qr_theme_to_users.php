<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('landing_tagline')->nullable()->after('theme_color');
            $table->string('landing_heading')->nullable()->after('landing_tagline');
            $table->text('landing_description')->nullable()->after('landing_heading');
            $table->string('qr_theme', 20)->default('classic')->after('landing_description');
        });

        // Migrate preset color names → hex
        $map = [
            'amber'   => '#b45309',
            'blue'    => '#1d4ed8',
            'emerald' => '#059669',
            'violet'  => '#6d28d9',
            'rose'    => '#be123c',
            'slate'   => '#334155',
        ];
        foreach ($map as $name => $hex) {
            DB::table('users')->where('theme_color', $name)->update(['theme_color' => $hex]);
        }
        DB::table('users')
            ->whereNull('theme_color')
            ->orWhereNotLike('theme_color', '#%')
            ->update(['theme_color' => '#b45309']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['landing_tagline', 'landing_heading', 'landing_description', 'qr_theme']);
        });
    }
};
