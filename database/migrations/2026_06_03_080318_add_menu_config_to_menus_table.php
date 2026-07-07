<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table("menus", function (Blueprint $t) {
            $t->boolean("has_sugar_options")->default(false)->after("is_available");
            $t->boolean("has_temperature_options")->default(false)->after("has_sugar_options");
            $t->json("flavors")->nullable()->after("has_temperature_options");
        });
    }
    public function down(): void {
        Schema::table("menus", function (Blueprint $t) {
            $t->dropColumn(["flavors","has_temperature_options","has_sugar_options"]);
        });
    }
};
