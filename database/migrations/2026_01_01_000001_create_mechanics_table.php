<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mechanics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('phone', 20);
            $t->text('address')->nullable();
            $t->string('specialization')->nullable();
            $t->boolean('is_available')->default(false)->index();
            $t->decimal('commission_rate', 5, 2)->default(20);
            $t->decimal('last_latitude', 10, 7)->nullable();
            $t->decimal('last_longitude', 10, 7)->nullable();
            $t->timestamp('last_located_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('mechanics'); }
};