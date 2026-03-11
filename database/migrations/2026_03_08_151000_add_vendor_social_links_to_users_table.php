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
            $table->string('vendor_instagram')->nullable()->after('vendor_bio');
            $table->string('vendor_whatsapp')->nullable()->after('vendor_instagram');
            $table->string('vendor_website')->nullable()->after('vendor_whatsapp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vendor_instagram', 'vendor_whatsapp', 'vendor_website']);
        });
    }
};
