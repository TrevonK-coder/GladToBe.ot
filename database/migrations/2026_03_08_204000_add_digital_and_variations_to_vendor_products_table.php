<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->string('product_type', 20)->default('physical')->after('category');
            $table->json('other_images')->nullable()->after('image_path');
            $table->json('variation_options')->nullable()->after('other_images');
            $table->string('digital_file_path')->nullable()->after('variation_options');
            $table->string('digital_file_name')->nullable()->after('digital_file_path');
            $table->string('digital_file_mime')->nullable()->after('digital_file_name');
            $table->unsignedBigInteger('digital_file_size')->nullable()->after('digital_file_mime');
            $table->unsignedInteger('download_limit')->nullable()->after('digital_file_size');
            $table->unsignedInteger('download_expiry_hours')->nullable()->after('download_limit');

            $table->index(['product_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropIndex(['product_type', 'is_active']);
            $table->dropColumn([
                'product_type',
                'other_images',
                'variation_options',
                'digital_file_path',
                'digital_file_name',
                'digital_file_mime',
                'digital_file_size',
                'download_limit',
                'download_expiry_hours',
            ]);
        });
    }
};
