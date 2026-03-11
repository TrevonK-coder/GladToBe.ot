<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->json('selected_variations')->nullable()->after('payment_meta');
            $table->string('digital_download_token', 80)->nullable()->after('selected_variations');
            $table->timestamp('digital_download_expires_at')->nullable()->after('digital_download_token');
            $table->unsignedInteger('digital_download_max')->nullable()->after('digital_download_expires_at');
            $table->unsignedInteger('digital_download_count')->default(0)->after('digital_download_max');
            $table->timestamp('digital_download_last_at')->nullable()->after('digital_download_count');
            $table->timestamp('digital_delivery_sent_at')->nullable()->after('digital_download_last_at');

            $table->index('digital_download_token');
            $table->index(['customer_user_id', 'digital_delivery_sent_at']);
        });
    }

    public function down(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->dropIndex(['digital_download_token']);
            $table->dropIndex(['customer_user_id', 'digital_delivery_sent_at']);
            $table->dropColumn([
                'selected_variations',
                'digital_download_token',
                'digital_download_expires_at',
                'digital_download_max',
                'digital_download_count',
                'digital_download_last_at',
                'digital_delivery_sent_at',
            ]);
        });
    }
};
