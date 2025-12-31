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
        Schema::create('prestamo_personal_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestamo_personal_id')->constrained('prestamo_personales')->onDelete('cascade');

            $table->text('img_path');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestamo_personal_imagenes');
    }
};
