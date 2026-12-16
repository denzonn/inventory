<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->decimal('conversion', 18, 4)->default(1); // ke satuan dasar
            $table->decimal('qty', 18, 4); // dalam unit_id, selalu positif
            $table->decimal('unit_cost', 18, 2)->nullable(); // per unit_id (stok masuk)
            // Masuk: batch_no + expired_at diketik, batch_id terisi saat posting. Keluar: batch_id dipilih (null = FEFO otomatis).
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('batch_no', 50)->nullable();
            $table->date('expired_at')->nullable();
            $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};
