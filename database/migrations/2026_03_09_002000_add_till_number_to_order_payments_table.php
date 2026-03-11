<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_payments', function (Blueprint $table) {
            $table->string('till_number', 40)->nullable()->after('reference');
            $table->string('checkout_request_id', 120)->nullable()->after('amount');
            $table->index('checkout_request_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_payments', function (Blueprint $table) {
            $table->dropIndex(['checkout_request_id']);
            $table->dropColumn(['till_number', 'checkout_request_id']);
        });
    }
};
