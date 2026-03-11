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
        Schema::table('vendor_withdrawal_requests', function (Blueprint $table) {
            $table->string('payout_reference')->nullable()->after('status');
            $table->text('rejection_reason')->nullable()->after('payout_reference');
            $table->json('status_timeline')->nullable()->after('rejection_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_withdrawal_requests', function (Blueprint $table) {
            $table->dropColumn(['payout_reference', 'rejection_reason', 'status_timeline']);
        });
    }
};
