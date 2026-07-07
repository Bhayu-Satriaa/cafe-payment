<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('superadmin_billing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('qris_image_path')->nullable();
            $table->text('qris_payload')->nullable();
            $table->string('merchant_name')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('superadmin_billing_settings');
    }
};
