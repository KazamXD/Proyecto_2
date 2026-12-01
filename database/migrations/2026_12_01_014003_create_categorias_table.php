<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->integer('categoria_id', autoIncrement: true);

            $table->string('categoria_nombre', 50);

            $table->integer('dias_max_prestamo')->default(7);

            $table->timestamp('eliminado_en')->nullable()->default(null);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
