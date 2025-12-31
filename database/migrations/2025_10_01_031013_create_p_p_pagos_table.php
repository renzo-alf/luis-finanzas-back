<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('p_p_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->onDelete('cascade');
            $table->foreignId('prestamo_personal_id')->constrained('prestamo_personales')->onDelete('cascade');

            $table->boolean('pago_negociado')->default(false);
            $table->dateTime('fecha_pago');
            $table->decimal('monto', 18, 2)->default(0.00);
            $table->string('numero_cuenta');
            $table->decimal('comision_extras', 18, 2)->default(0.00);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('p_p_pagos');
    }
};
