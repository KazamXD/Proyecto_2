<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('equipos', 'cantidad_total')) {
            Schema::table('equipos', function (Blueprint $table) {
                $table->unsignedInteger('cantidad_total')->default(1);
            });
        }

        if (!Schema::hasColumn('equipos', 'cantidad_disponible')) {
            Schema::table('equipos', function (Blueprint $table) {
                $table->unsignedInteger('cantidad_disponible')->default(1);
            });
        }

        $prestamosActivos = DB::table('prestamo_detalle as pd')
            ->join('prestamos as p', 'pd.prestamo_id', '=', 'p.id_prestamo')
            ->whereIn('p.estado', ['prestado', 'retrasado'])
            ->whereNull('p.fecha_devolucion')
            ->select('pd.equipo_id', DB::raw('SUM(pd.cantidad) as cantidad_prestada'))
            ->groupBy('pd.equipo_id')
            ->get();

        foreach ($prestamosActivos as $prestamo) {
            $cantidad = (int) $prestamo->cantidad_prestada;

            DB::table('equipos')
                ->where('id_equipo', $prestamo->equipo_id)
                ->update([
                    'cantidad_total' => DB::raw(
                        "GREATEST(cantidad_total, {$cantidad})"
                    ),
                    'cantidad_disponible' => 0,
                ]);
        }
    }

    public function down(): void
    {
        // Se conservan las columnas para evitar perder datos de inventario.
    }
};
