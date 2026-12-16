<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
            // "warehouse:product:batch:location" (0 = null). Unik walau batch/location null (NULL tidak unik di index MySQL).
            $table->string('dimension_key', 80)->unique();
            $table->decimal('qty_on_hand', 18, 4)->default(0);
            $table->decimal('qty_reserved', 18, 4)->default(0);
            $table->timestamps();
            $table->index(['warehouse_id', 'product_id', 'batch_id', 'location_id'], 'stock_balances_dimension_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
    }
};
