<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Minted Gold sells gold bars, so products need a weight and purity, and the
 * money columns must hold naira prices for large bars (a 1 kg bar costs far
 * more than the old 999,999.99 limit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('weight_grams', 10, 3)->nullable();
            $table->string('purity', 20)->nullable();   // e.g. "999.9" (24K)
            $table->string('refiner', 100)->nullable(); // who made the bar
            $table->decimal('price', 15, 2)->change();
            $table->decimal('slang_price', 15, 2)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('price', 15, 2)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('total_amount', 15, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['weight_grams', 'purity', 'refiner']);
        });
    }
};
