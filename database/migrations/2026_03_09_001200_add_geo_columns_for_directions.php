<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('vendor_shop_latitude', 10, 7)->nullable()->after('vendor_shop_location');
            $table->decimal('vendor_shop_longitude', 10, 7)->nullable()->after('vendor_shop_latitude');
        });

        Schema::table('pickup_locations', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('country');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('vendor_shipping_profiles', function (Blueprint $table) {
            $table->decimal('custom_latitude', 10, 7)->nullable()->after('custom_country');
            $table->decimal('custom_longitude', 10, 7)->nullable()->after('custom_latitude');
        });

        Schema::table('order_shipments', function (Blueprint $table) {
            $table->decimal('pickup_latitude', 10, 7)->nullable()->after('pickup_country');
            $table->decimal('pickup_longitude', 10, 7)->nullable()->after('pickup_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('order_shipments', function (Blueprint $table) {
            $table->dropColumn(['pickup_latitude', 'pickup_longitude']);
        });

        Schema::table('vendor_shipping_profiles', function (Blueprint $table) {
            $table->dropColumn(['custom_latitude', 'custom_longitude']);
        });

        Schema::table('pickup_locations', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vendor_shop_latitude', 'vendor_shop_longitude']);
        });
    }
};
