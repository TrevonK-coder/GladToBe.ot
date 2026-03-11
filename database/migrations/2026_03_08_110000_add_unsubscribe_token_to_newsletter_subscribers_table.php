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
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->string('unsubscribe_token', 64)->nullable()->unique()->after('email');
        });

        $ids = DB::table('newsletter_subscribers')
            ->whereNull('unsubscribe_token')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            do {
                $token = Str::random(48);
            } while (DB::table('newsletter_subscribers')->where('unsubscribe_token', $token)->exists());

            DB::table('newsletter_subscribers')
                ->where('id', $id)
                ->update(['unsubscribe_token' => $token]);
        }
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropUnique(['unsubscribe_token']);
            $table->dropColumn('unsubscribe_token');
        });
    }
};
