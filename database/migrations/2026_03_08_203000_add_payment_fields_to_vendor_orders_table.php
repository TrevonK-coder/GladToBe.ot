<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->string('payment_method', 40)->default('custom')->after('total_amount');
            $table->string('payment_status', 40)->default('pending')->after('payment_method');
            $table->string('payment_reference', 120)->nullable()->after('payment_status');
            $table->json('payment_meta')->nullable()->after('payment_reference');

            $table->index(['payment_method', 'payment_status']);
            $table->index('payment_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->dropIndex(['payment_method', 'payment_status']);
            $table->dropIndex(['payment_reference']);
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'payment_reference',
                'payment_meta',
            ]);
        });
    }
};
