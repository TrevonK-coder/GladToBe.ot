<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_withdrawal_requests', function (Blueprint $table) {
            $table->timestamp('payout_sent_at')->nullable()->after('payout_reference');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_withdrawal_requests', function (Blueprint $table) {
            $table->dropColumn('payout_sent_at');
        });
    }
};
