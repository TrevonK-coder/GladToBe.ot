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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_manage_commission')->default(false)->after('vendor_store_name');
            $table->boolean('can_approve_vendors')->default(false)->after('can_manage_commission');
            $table->timestamp('vendor_approved_at')->nullable()->after('can_approve_vendors');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['can_manage_commission', 'can_approve_vendors', 'vendor_approved_at']);
        });
    }
};
