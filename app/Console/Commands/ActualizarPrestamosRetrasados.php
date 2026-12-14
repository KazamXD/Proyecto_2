<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Prestamos;

class ActualizarPrestamosRetrasados extends Command
{
    protected $signature = 'prestamos:actualizar-retrasos';

    protected $description = 'Actualizar el estado de los préstamos retrasados';

    public function handle(): int
    {
        // Actualizar los préstamos cuya fecha límite ha vencido
        $actualizados = Prestamos::where('estado', 'prestado')
            ->whereNull('fecha_devolucion')
            ->where('fecha_limite', '<', now())
            ->update([
                'estado' => 'retrasado'
            ]);

        $this->info("Préstamos actualizados: " . $actualizados);

        return Command::SUCCESS;
    }
}