<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('category')->constrained('events')->nullOnDelete();
            $table->unsignedInteger('ticket_group_size')->nullable()->after('stock');
            $table->unsignedInteger('ticket_max_per_order')->nullable()->after('ticket_group_size');
            $table->string('ticket_code_prefix', 20)->nullable()->after('ticket_max_per_order');
            $table->index(['event_id', 'product_type']);
        });
    }

    public function down(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropIndex(['event_id', 'product_type']);
            $table->dropConstrainedForeignId('event_id');
            $table->dropColumn(['ticket_group_size', 'ticket_max_per_order', 'ticket_code_prefix']);
        });
    }
};
