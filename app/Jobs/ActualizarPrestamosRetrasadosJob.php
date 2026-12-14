<?php

namespace App\Jobs;

use App\Models\Prestamos;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ActualizarPrestamosRetrasadosJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Prestamos::where('estado', 'prestado')
            ->whereNull('fecha_devolucion')
            ->where('fecha_limite', '<', now())
            ->update([
                'estado' => 'retrasado'
            ]);
    }
}