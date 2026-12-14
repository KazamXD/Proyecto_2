<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolPermisoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permisosPorRol = [
            // Administrador
            1 => [
                'categorias.crear',
                'categorias.editar',
                'categorias.eliminar',
                'categorias.ver',
                'equipos.crear',
                'equipos.editar',
                'equipos.eliminar',
                'equipos.ver',
                'prestamos.crear',
                'prestamos.devolver',
                'prestamos.ver',
                'proveedores.crear',
                'proveedores.editar',
                'proveedores.eliminar',
                'proveedores.ver',
                'reportes.ver',
                'solicitudes.aprobar',
                'solicitudes.cancelar',
                'solicitudes.crear',
                'solicitudes.rechazar',
                'solicitudes.ver_propias',
                'solicitudes.ver_todas',
                'usuarios.crear',
                'usuarios.editar',
                'usuarios.eliminar',
                'usuarios.ver'
            ],
            // Operador de Préstamos
            2 => [
                'equipos.ver',
                'prestamos.crear',
                'prestamos.devolver',
                'prestamos.ver',
                'solicitudes.aprobar',
                'solicitudes.cancelar',
                'solicitudes.rechazar',
                'solicitudes.ver_todas', 
                'solicitudes.ver_propias',
                'solicitudes.crear'
            ],
            // Usuario Estándar
            3 => [
                'solicitudes.cancelar',
                'solicitudes.crear',
                'solicitudes.ver_propias'
        
            ],
        ];

        foreach ($permisosPorRol as $rolId => $permisos) {
            foreach ($permisos as $clave) {
                $permiso = DB::table('permisos')->where('clave', $clave)->value('id_permiso');
                if ($permiso === null) {
                    throw new \Exception("Permiso con clave '{$clave}' no encontrado en la tabla 'permisos'.");
                }
                DB::table('rol_permiso')->insertOrIgnore([
                    'rol_id' => $rolId,
                    'permiso_clave' => $permiso,
                ]);
            }
        }
    }
}
