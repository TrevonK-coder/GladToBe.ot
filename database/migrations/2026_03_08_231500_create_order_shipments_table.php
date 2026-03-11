<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vendor_order_id')->unique()->constrained('vendor_orders')->cascadeOnDelete();
            $table->foreignId('pickup_location_id')->nullable()->constrained('pickup_locations')->nullOnDelete();
            $table->boolean('uses_custom_pickup')->default(false);
            $table->string('pickup_name')->nullable();
            $table->string('pickup_phone', 40)->nullable();
            $table->string('pickup_address_line_1')->nullable();
            $table->string('pickup_address_line_2')->nullable();
            $table->string('pickup_city', 120)->nullable();
            $table->string('pickup_state', 120)->nullable();
            $table->string('pickup_country', 120)->nullable();
            $table->text('pickup_instructions')->nullable();
            $table->string('delivery_name')->nullable();
            $table->string('delivery_phone', 40)->nullable();
            $table->string('delivery_address_line_1')->nullable();
            $table->string('delivery_address_line_2')->nullable();
            $table->string('delivery_city', 120)->nullable();
            $table->string('delivery_state', 120)->nullable();
            $table->string('delivery_country', 120)->nullable();
            $table->string('courier_name')->nullable();
            $table->string('courier_phone', 40)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->string('status', 40)->default('created');
            $table->string('current_location')->nullable();
            $table->text('notes')->nullable();
            $table->json('status_timeline')->nullable();
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('last_customer_notified_at')->nullable();
            $table->string('last_customer_notified_status', 40)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['customer_user_id', 'status']);
            $table->index(['tracking_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_shipments');
    }
};
