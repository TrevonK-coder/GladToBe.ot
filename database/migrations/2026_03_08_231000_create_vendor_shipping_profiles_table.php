<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_shipping_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('pickup_location_id')->nullable()->constrained('pickup_locations')->nullOnDelete();
            $table->boolean('use_custom_pickup')->default(false);
            $table->string('custom_pickup_name')->nullable();
            $table->string('custom_contact_phone', 40)->nullable();
            $table->string('custom_address_line_1')->nullable();
            $table->string('custom_address_line_2')->nullable();
            $table->string('custom_city', 120)->nullable();
            $table->string('custom_state', 120)->nullable();
            $table->string('custom_country', 120)->nullable();
            $table->text('custom_instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_shipping_profiles');
    }
};
