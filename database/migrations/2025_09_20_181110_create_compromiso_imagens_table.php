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
        Schema::create('compromiso_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compromiso_id')->constrained('compromisos')->onDelete('cascade');

            $table->text('img_path');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compromiso_imagenes');
    }
};
