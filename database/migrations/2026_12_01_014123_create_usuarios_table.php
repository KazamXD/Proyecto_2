<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {

            $table->integer('id', autoIncrement: true);

            $table->integer('rol_id');

            $table->string('nombre', 50);
            $table->string('apellido', 50);

            $table->string('email', 100)->unique();
            $table->string('nom_usuario', 50)->unique();

            $table->string('password_hash', 255);

            $table->integer('intento_ingreso')->default(3);

            $table->dateTime('bloqueado_hasta')->nullable();

            $table->timestamp('desactivado_en')->nullable();

            // Columna calculada automáticamente por MariaDB
            $table->boolean('activo')
                ->virtualAs('`desactivado_en` IS NULL');

            // Necesario para "Recordarme" de Laravel
            $table->rememberToken();

            // Relación con rol
            $table->foreign('rol_id', 'fk_usuarios_rol')
                ->references('id_rol')
                ->on('rol');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
