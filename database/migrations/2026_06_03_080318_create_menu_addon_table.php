<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create("menu_addon", function (Blueprint $t) {
            $t->id();
            $t->foreignId("menu_id")->constrained("menus")->onDelete("cascade");
            $t->foreignId("add_on_id")->constrained("add_ons")->onDelete("cascade");
            $t->unique(["menu_id","add_on_id"]);
        });
    }
    public function down(): void { Schema::dropIfExists("menu_addon"); }
};
