<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mechanic_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mechanic_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->timestamp('recorded_at')->useCurrent();
            $t->index(['order_id', 'recorded_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('mechanic_locations'); }
};