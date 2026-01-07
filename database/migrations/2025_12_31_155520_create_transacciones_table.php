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
        Schema::create('transacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->onDelete('cascade');

            $table->enum("tipo", ["deposito", "retiro", "tranferencia", "retencion", "liberar", "inicio"]);
            $table->enum("flujo", ["entrada", "salida"]);
            $table->enum("estado", ["pendiente", "completo", "rechazado"]);
            $table->decimal('monto', 18, 2);
            $table->string('origen_id');
            $table->enum("origen_tipo", ["ingreso", "gasto", "prestamo", "inversion", "compromiso", "ahorro"]);
            $table->dateTime('fecha_artificial')->nullable();
            $table->text("descripcion")->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transacciones');
    }
};
