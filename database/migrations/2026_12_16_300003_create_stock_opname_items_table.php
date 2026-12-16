<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Snapshot per produk + batch + lokasi saat opname dimulai, plus hasil hitung. Qty dalam satuan dasar. */
    public function up(): void
    {
        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('qty_system', 18, 4);
            $table->decimal('unit_cost', 18, 2)->default(0); // harga pokok saat snapshot (nilai selisih)
            $table->decimal('qty_counted', 18, 4)->nullable();
            $table->decimal('qty_diff', 18, 4)->nullable(); // dihitung saat input hitung, lihat StockOpnameService::count
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('counted_at')->nullable();
            $table->string('counted_via', 10)->nullable(); // web | mobile
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
    }
};
