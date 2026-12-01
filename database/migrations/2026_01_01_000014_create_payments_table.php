<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete(); // one payment per order
            $t->string('method', 20); // tunai|transfer|qris
            $t->decimal('amount', 12, 2);
            $t->string('status', 20)->default('menunggu')->index(); // menunggu|berhasil|gagal
            $t->string('reference', 60)->nullable()->unique();
            $t->boolean('is_demo')->default(true);
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('payments'); }
};