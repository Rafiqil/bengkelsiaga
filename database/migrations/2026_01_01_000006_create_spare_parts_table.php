<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_parts', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 40)->unique();
            $t->string('name');
            $t->string('vehicle_type', 10)->default('semua'); // motor|mobil|semua
            $t->decimal('price', 12, 2)->default(0);
            $t->unsignedInteger('stock')->default(0); // unsigned: DB rejects negatives
            $t->unsignedInteger('min_stock')->default(5);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('spare_parts'); }
};