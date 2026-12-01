<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('receipt_number', 30)->unique();
            $t->timestamp('issued_at');
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('receipts'); }
};