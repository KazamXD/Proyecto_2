<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestamo_detalle', function (Blueprint $table) {
            $table->integer('prestamo_id');
            $table->integer('equipo_id');
            $table->integer('cantidad')->default(1);

            $table->primary(['prestamo_id', 'equipo_id']);

            $table->foreign('prestamo_id', 'fk_detalle_prestamo')
                ->references('id_prestamo')
                ->on('prestamos')
                ->cascadeOnDelete();

            $table->foreign('equipo_id', 'fk_detalle_equipo')
                ->references('id_equipo')
                ->on('equipos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestamo_detalle');
    }
};
