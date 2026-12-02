<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->integer('id_permiso', autoIncrement: true);
            $table->string('clave', 100)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};
