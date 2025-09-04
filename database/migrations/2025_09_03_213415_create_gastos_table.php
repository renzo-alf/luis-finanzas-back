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
        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_cuenta_id')->constrained('usuario_cuentas')->onDelete('cascade');

            $table->dateTime('fecha_ingreso');
            $table->decimal('monto', 18, 2)->default(0.00);
            $table->string('categoria');
            $table->boolean('costo_fijo');
            $table->text('descripcion')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
