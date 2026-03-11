<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_withdrawal_requests', function (Blueprint $table) {
            $table->string('mpesa_originator_conversation_id')->nullable()->after('payout_sent_at');
            $table->string('mpesa_conversation_id')->nullable()->after('mpesa_originator_conversation_id');
            $table->integer('mpesa_result_code')->nullable()->after('mpesa_conversation_id');
            $table->text('mpesa_result_desc')->nullable()->after('mpesa_result_code');

            $table->index('mpesa_originator_conversation_id', 'vendor_withdrawals_mpesa_originator_idx');
            $table->index('mpesa_conversation_id', 'vendor_withdrawals_mpesa_conversation_idx');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_withdrawal_requests', function (Blueprint $table) {
            $table->dropIndex('vendor_withdrawals_mpesa_originator_idx');
            $table->dropIndex('vendor_withdrawals_mpesa_conversation_idx');
            $table->dropColumn([
                'mpesa_originator_conversation_id',
                'mpesa_conversation_id',
                'mpesa_result_code',
                'mpesa_result_desc',
            ]);
        });
    }
};
