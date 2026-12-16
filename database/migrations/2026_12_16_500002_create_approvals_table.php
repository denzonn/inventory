<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu baris per level per pengajuan (round). Saat diajukan semua level dibuat: level 1 pending, sisanya waiting.
     * role_id/user_id = salinan step aturan saat diajukan (aturan yang diubah kemudian tidak memengaruhi pengajuan berjalan).
     */
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->morphs('approvable');
            $table->string('document_type', 30);
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2)->default(0);
            $table->foreignId('approval_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('round')->default(1);
            $table->unsignedTinyInteger('level');
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20);
            $table->text('notes')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'warehouse_id']);
            $table->index('approver_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};
