<?php

namespace App\Jobs;

use App\Models\Prestamos;
use App\Services\ServicioBitacora;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ActualizarPrestamosRetrasadosJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        DB::transaction(function () {
        $prestamos = Prestamos::where('estado', 'prestado')
            ->whereNull('fecha_devolucion')
            ->where('fecha_limite', '<', now())
            ->orderBy('id_prestamo')
                ->lockForUpdate()
                ->get();

        foreach ($prestamos as $prestamo) {

                // Actualizar estado
                $prestamo->estado = 'retrasado';
                $prestamo->save();

                // Registrar cambio automático en bitácora
                ServicioBitacora::registrar(
                    null,
                    'ACTUALIZAR_RETRASO',
                    'prestamos',
                    $prestamo->id_prestamo,
                    ['estado' => 'prestado'],
                    ['estado' => 'retrasado']
                );
            }
        }, 3);
    }   

}