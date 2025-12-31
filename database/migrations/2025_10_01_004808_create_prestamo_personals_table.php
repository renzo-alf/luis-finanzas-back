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
        Schema::create('prestamo_personales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->onDelete('cascade');

            $table->string('entidad');
            $table->decimal('monto', 18, 2)->default(0.00);
            $table->decimal('interes_mora_otros', 18, 2)->default(0.00);
            $table->dateTime('fecha_desembolso');
            $table->integer('numero_cuotas');
            $table->integer('tea');
            $table->integer('tcea');
            $table->boolean('desgravamen');
            $table->decimal('desgravamen_monto', 18, 2)->default(0.00);
            $table->decimal('mensual_cuota', 18, 2)->default(0.00);
            $table->string('dia_pago');
            $table->string('estado')->default('en_curso');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestamo_personales');
    }
};
