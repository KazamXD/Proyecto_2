<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol_permiso', function (Blueprint $table) {

            $table->integer('rol_id');
            $table->integer('permiso_id');

            // Llave primaria compuesta
            $table->primary(['rol_id', 'permiso_id']);

            // Relación con rol
            $table->foreign('rol_id',)
                ->references('id_rol')
                ->on('rol')
                ->cascadeOnDelete();

            // Relación con permisos
            $table->foreign('permiso_id',)
                ->references('id_permiso')
                ->on('permisos')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permiso');
    }
};
