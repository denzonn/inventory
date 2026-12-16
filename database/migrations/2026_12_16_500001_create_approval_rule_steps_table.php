<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Level approval berurutan: approver = role (dibatasi akses cabang dokumen) atau user tertentu. */
    public function up(): void
    {
        Schema::create('approval_rule_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_rule_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->foreignId('role_id')->nullable()->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['approval_rule_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_rule_steps');
    }
};
