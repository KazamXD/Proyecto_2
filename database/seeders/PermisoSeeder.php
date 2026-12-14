<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermisoSeeder extends Seeder
{
    public function run(): void
    {
        $permisos = [
            // Categorías
            'categorias.crear',
            'categorias.editar',
            'categorias.eliminar',
            'categorias.ver',

            // Equipos
            'equipos.crear',
            'equipos.editar',
            'equipos.eliminar',
            'equipos.ver',

            // Préstamos
            'prestamos.crear',
            'prestamos.devolver',
            'prestamos.ver',

            // Proveedores
            'proveedores.crear',
            'proveedores.editar',
            'proveedores.eliminar',
            'proveedores.ver',

            // Reportes
            'reportes.ver',

            // Solicitudes
            'solicitudes.aprobar',
            'solicitudes.cancelar',
            'solicitudes.crear',
            'solicitudes.rechazar',
            'solicitudes.ver_propias',
            'solicitudes.ver_todas',

            // Usuarios
            'usuarios.crear',
            'usuarios.editar',
            'usuarios.eliminar',
            'usuarios.ver',
        ];

        foreach ($permisos as $permiso) {
            DB::table('permisos')->insertOrIgnore([
                'clave' => $permiso,
            ]);
        }
    }
}