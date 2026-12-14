<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ActualizarPrestamosRetrasadosJob;

class ActualizarPrestamosRetrasados extends Command
{
    protected $signature = 'prestamos:actualizar-retrasos';

    protected $description = 'Actualizar el estado de los préstamos retrasados';

    public function handle(): int
    {
        ActualizarPrestamosRetrasadosJob::dispatch();

        $this->info('Trabajo enviado a la cola.');

        return Command::SUCCESS;
    }
}