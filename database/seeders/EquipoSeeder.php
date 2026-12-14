<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EquipoSeeder extends Seeder
{
    public function run(): void
    {
        $equipos = [
            ['Laptops', 'LAP-001', 'Disponible'],
            ['Laptops', 'LAP-002', 'Disponible'],
            ['Laptops', 'LAP-003', 'Mantenimiento'],
            ['Laptops', 'LAP-004', 'Disponible'],
            ['Laptops', 'LAP-005', 'Disponible'],

            ['Proyectores', 'PROY-001', 'Disponible'],
            ['Proyectores', 'PROY-002', 'Disponible'],
            ['Proyectores', 'PROY-003', 'Disponible'],

            ['Cables y Adaptadores', 'CABLE-HDMI-01', 'Disponible'],
            ['Cables y Adaptadores', 'CABLE-HDMI-02', 'Disponible'],
            ['Cables y Adaptadores', 'CABLE-HDMI-03', 'Disponible'],
        ];

        foreach ($equipos as $equipo) {

            $categoriaId = DB::table('categorias')
                ->where('categoria_nombre', $equipo[0])
                ->value('categoria_id');

            if ($categoriaId === null) {
                throw new \RuntimeException(
                    'No existe la categoría: ' . $equipo[0]
                );
            }

            DB::table('equipos')->insertOrIgnore([
                'id_categoria' => $categoriaId,
                'codigo' => $equipo[1],
                'nombre_estado' => $equipo[2],
                'ruta_imagen' => null,
            ]);
        }
    }
}