<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Textos y espaciados de las firmas, por reporte. Sin fila, el reporte usa sus valores originales. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reporte_firmas', function (Blueprint $table) {
            $table->id();
            $table->string('reporte', 40)->unique();
            $table->text('configuracion');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporte_firmas');
    }
};
