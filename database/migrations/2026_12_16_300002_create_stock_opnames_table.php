<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sesi stock opname (OPN/...): draft -> in_progress -> posted | cancelled. */
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('scope', 20)->default('all'); // all | category | location
            $table->json('scope_ids')->nullable(); // id kategori / lokasi sesuai scope
            $table->boolean('freeze')->default(false);
            $table->json('counter_ids')->nullable(); // petugas penghitung (users.id)
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->dateTime('snapshot_at')->nullable();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['warehouse_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opnames');
    }
};
