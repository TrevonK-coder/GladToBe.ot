<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_order_id');
            $table->string('method');
            $table->string('reference')->nullable();
            $table->string('name')->nullable();
            $table->date('date')->nullable();
            $table->string('status')->default('pending');
            $table->string('reason')->nullable();
            $table->integer('amount')->nullable();
            $table->timestamps();

            $table->foreign('vendor_order_id')->references('id')->on('vendor_orders')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
