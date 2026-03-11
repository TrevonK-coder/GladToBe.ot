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
            $table->string('vendor_profile_image')->nullable()->after('vendor_store_name');
            $table->string('vendor_tagline')->nullable()->after('vendor_profile_image');
            $table->text('vendor_bio')->nullable()->after('vendor_tagline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vendor_profile_image', 'vendor_tagline', 'vendor_bio']);
        });
    }
};
