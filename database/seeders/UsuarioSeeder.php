<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('usuarios')->insertOrIgnore([
            [
                'rol_id' => 1,
                'nombre' => 'Carlos',
                'apellido' => 'Admin',
                'email' => 'carlos@empresa.com',
                'nom_usuario' => 'cadmin',
                'password_hash' => '$2y$10$XE0wNra/.p078Yu9YSyOSuN5n/7.y2gkA5.LGnVAFpU4CN0A2OK6K',
                'desactivado_en' => null,
            ],
            [
                'rol_id' => 2,
                'nombre' => 'Ana',
                'apellido' => 'Operadora',
                'email' => 'ana@empresa.com',
                'nom_usuario' => 'aoperadora',
                'password_hash' => '$2y$12$6ZA.zltbJfFmQb9XWJAUbucl0tGBIk6/hK/EnqCucsb3fATXfZ5SC',
                'desactivado_en' => null,
            ],
            [
                'rol_id' => 3,
                'nombre' => 'Luis',
                'apellido' => 'Empleado',
                'email' => 'luis@empresa.com',
                'nom_usuario' => 'lempleado',
                'password_hash' => '$2y$12$Dmk34j0V01jNDawEHrmqb.QZE9UxI1uDQaY2RY6e.WP0gH55ISaY.',
                'desactivado_en' => null,
            ],
            [
                'rol_id' => 3,
                'nombre' => 'Marta',
                'apellido' => 'Inactiva',
                'email' => 'marta@empresa.com',
                'nom_usuario' => 'minactiva',
                'password_hash' => '$2y$10$e8.wT.wT.wT.wT.wT.wT.wu',
                'desactivado_en' => '2023-10-01 10:00:00',
            ],
        ]);
    }
}