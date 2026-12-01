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
        Schema::create('prestamo_detalle', function(Blueprint $table){
            $table->integer('id_prestamo', autoIncrement: true);
            $table-> integer('equipo_id');
            $table-> integer('cantidad')-> default(1);
            $table->primary(['id_prestamo', 'equipo_id']);

            //fk
            $table-> foreign('id_prestamo')-> references('id_prestamo')-> on('prestamos')->cascadeOnDelete();

            $table-> foreign('equipo_id')-> references('id_equipo')-> on('equipos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestamo_detalle');
    }
};
