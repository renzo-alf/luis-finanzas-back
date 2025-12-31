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
        Schema::create('creditos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            $table->string('entidad');
            $table->string('moneda');
            $table->decimal('monto', 18, 2)->default(0.00);
            $table->string('categoria', 255);
            $table->dateTime('fecha_cierre');
            $table->dateTime('fecha_pago');
            $table->integer('tea');
            $table->integer('tcea');
            $table->string('estado')->default('en_curso');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creditos');
    }
};
