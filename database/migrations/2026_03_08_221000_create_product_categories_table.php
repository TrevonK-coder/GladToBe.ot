<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 140)->unique();
            $table->timestamps();
        });

        $existingCategories = DB::table('vendor_products')
            ->select('category')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category');

        foreach ($existingCategories as $category) {
            $name = trim((string) $category);
            if ($name === '') {
                continue;
            }

            $baseSlug = Str::slug($name);
            $slug = $baseSlug !== '' ? $baseSlug : 'category';
            $suffix = 2;
            while (DB::table('product_categories')->where('slug', $slug)->exists()) {
                $slug = ($baseSlug !== '' ? $baseSlug : 'category') . '-' . $suffix;
                $suffix++;
            }

            DB::table('product_categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
