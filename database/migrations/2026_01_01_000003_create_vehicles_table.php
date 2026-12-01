<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // motor|mobil
            $t->string('brand', 60);
            $t->string('model', 60);
            $t->string('plate_number', 15)->index();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('vehicles'); }
};