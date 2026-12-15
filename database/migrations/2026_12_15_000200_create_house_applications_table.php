<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Bring your brand home": brands asking to open a house on Glad To Be.
        Schema::create('house_applications', function (Blueprint $table) {
            $table->id();
            $table->string('brand_name');
            $table->string('contact_name');
            $table->string('email');
            $table->string('socials', 500)->nullable();
            $table->text('makes');
            $table->string('region', 2); // KE or CA
            $table->string('status', 20)->default('new');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // On the shared Supabase database every shop table has RLS on, so the public
        // Supabase API can't read it. The shop's own role owns the table and is not affected.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table house_applications enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('house_applications');
    }
};
