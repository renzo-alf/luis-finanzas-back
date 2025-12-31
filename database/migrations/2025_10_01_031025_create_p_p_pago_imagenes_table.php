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
        Schema::create('p_p_pago_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('p_p_pago_id')->constrained('p_p_pagos')->onDelete('cascade');

            $table->text('img_path');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('p_p_pago_imagenes');
    }
};
