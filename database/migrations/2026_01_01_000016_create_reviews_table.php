<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('mechanic_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating'); // 1-5, validated in the request
            $t->text('comment')->nullable();
            $t->text('mechanic_feedback')->nullable();
            $t->timestamps();
            $t->index('mechanic_id');
        });
    }

    public function down(): void { Schema::dropIfExists('reviews'); }
};