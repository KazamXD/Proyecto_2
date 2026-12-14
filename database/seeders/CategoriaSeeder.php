<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['categoria_nombre' => 'Laptops', 'dias_max_prestamo' => 7],
            ['categoria_nombre' => 'Proyectores', 'dias_max_prestamo' => 3],
            ['categoria_nombre' => 'Cables y Adaptadores', 'dias_max_prestamo' => 1],
            ['categoria_nombre' => 'Tablets', 'dias_max_prestamo' => 5],
        ];

        foreach ($categorias as $categoria) {
            DB::table('categorias')->updateOrInsert(
                ['categoria_nombre' => $categoria['categoria_nombre']],
                ['dias_max_prestamo' => $categoria['dias_max_prestamo']]
            );
        }
    }
}