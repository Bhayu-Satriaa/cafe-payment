<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'owner', 'cashier', 'kitchen'])->default('cashier')->after('email');
            $table->string('phone', 20)->nullable()->after('password');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->string('restaurant_name')->nullable()->after('last_login_at');
            $table->foreignId('owner_id')->nullable()->constrained('users')->onDelete('set null')->after('restaurant_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->dropColumn(['role', 'phone', 'is_active', 'last_login_at', 'restaurant_name', 'owner_id']);
        });
    }
};
