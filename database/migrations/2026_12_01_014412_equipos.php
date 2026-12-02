<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table) {

            $table->integer('id_equipo', autoIncrement: true);

            $table->integer('id_categoria');

            $table->string('codigo', 30)->unique();

            $table->string('nombre_estado', 50)
                ->default('Disponible');

            $table->string('ruta_imagen', 254)
                ->nullable();

            $table->timestamp('eliminado_en')
                ->nullable()
                ->default(null);

            // Clave foránea hacia categorias
            $table->foreign('id_categoria', 'fk_equipos_categoria_id') -> references('categoria_id') ->on ('categorias');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
