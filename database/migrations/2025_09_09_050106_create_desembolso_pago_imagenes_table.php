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
        Schema::create('desembolso_pago_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desembolso_pago_id')->constrained('desembolso_pagos')->onDelete('cascade');

            $table->text('img_path');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('desembolso_pago_imagenes');
    }
};
