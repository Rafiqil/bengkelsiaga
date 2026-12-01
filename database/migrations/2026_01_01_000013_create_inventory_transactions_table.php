<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spare_part_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 10); // masuk|keluar|koreksi
            $t->integer('quantity');
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['spare_part_id', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('inventory_transactions'); }
};