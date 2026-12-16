<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->decimal('conversion', 18, 4)->default(1); // ke satuan dasar
            // Draft: dipilih (null = FEFO). Setelah kirim: batch yang benar-benar keluar (baris dipecah per batch).
            $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('qty_sent', 18, 4); // dalam unit_id
            $table->decimal('qty_received', 18, 4)->nullable(); // dalam unit_id, diisi saat terima
            $table->string('notes')->nullable(); // keterangan selisih
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_items');
    }
};
