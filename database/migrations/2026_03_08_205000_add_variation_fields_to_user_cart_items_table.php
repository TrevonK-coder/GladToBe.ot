<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $rows = DB::select('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?', [$indexName]);

        return ! empty($rows);
    }

    public function up(): void
    {
        Schema::table('user_cart_items', function (Blueprint $table) {
            if (! Schema::hasColumn('user_cart_items', 'variation_hash')) {
                $table->string('variation_hash', 64)->default('')->after('slug');
            }

            if (! Schema::hasColumn('user_cart_items', 'selected_variations')) {
                $table->json('selected_variations')->nullable()->after('variation_hash');
            }
        });

        if (! $this->indexExists('user_cart_items', 'user_cart_items_user_id_idx')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->index('user_id', 'user_cart_items_user_id_idx');
            });
        }

        if ($this->indexExists('user_cart_items', 'user_cart_items_user_id_slug_unique')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->dropUnique('user_cart_items_user_id_slug_unique');
            });
        }

        if (! $this->indexExists('user_cart_items', 'user_cart_items_user_id_slug_variation_hash_unique')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->unique(['user_id', 'slug', 'variation_hash'], 'user_cart_items_user_id_slug_variation_hash_unique');
            });
        }

        if (! $this->indexExists('user_cart_items', 'user_cart_items_user_id_updated_at_index')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->index(['user_id', 'updated_at']);
            });
        }

    }

    public function down(): void
    {
        if ($this->indexExists('user_cart_items', 'user_cart_items_user_id_updated_at_index')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->dropIndex('user_cart_items_user_id_updated_at_index');
            });
        }

        if ($this->indexExists('user_cart_items', 'user_cart_items_user_id_slug_variation_hash_unique')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->dropUnique('user_cart_items_user_id_slug_variation_hash_unique');
            });
        }

        if (! $this->indexExists('user_cart_items', 'user_cart_items_user_id_slug_unique')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->unique(['user_id', 'slug'], 'user_cart_items_user_id_slug_unique');
            });
        }

        Schema::table('user_cart_items', function (Blueprint $table) {
            $dropColumns = [];

            if (Schema::hasColumn('user_cart_items', 'variation_hash')) {
                $dropColumns[] = 'variation_hash';
            }

            if (Schema::hasColumn('user_cart_items', 'selected_variations')) {
                $dropColumns[] = 'selected_variations';
            }

            if (! empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });

        if ($this->indexExists('user_cart_items', 'user_cart_items_user_id_idx')) {
            Schema::table('user_cart_items', function (Blueprint $table) {
                $table->dropIndex('user_cart_items_user_id_idx');
            });
        }
    }
};
