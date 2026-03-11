<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_shipping_profile_pickup_location', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_shipping_profile_id');
            $table->unsignedBigInteger('pickup_location_id');
            $table->timestamps();

            $table->unique(['vendor_shipping_profile_id', 'pickup_location_id'], 'vsp_pickup_unique');
            $table->foreign('vendor_shipping_profile_id', 'vsppl_profile_fk')
                ->references('id')
                ->on('vendor_shipping_profiles')
                ->cascadeOnDelete();
            $table->foreign('pickup_location_id', 'vsppl_pickup_fk')
                ->references('id')
                ->on('pickup_locations')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_shipping_profile_pickup_location');
    }
};
