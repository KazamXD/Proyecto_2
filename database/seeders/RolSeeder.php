<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Administrador',
            'Operador de Préstamos',
            'Usuario Estándar',
        ];

        foreach ($roles as $rol) {
            DB::table('rol')->insertOrIgnore([
                'nombre_rol' => $rol,
            ]);
        }
    }
}