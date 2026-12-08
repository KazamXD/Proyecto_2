<?php

namespace App\Models;
use Illuminate\Support\Facades\DB;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function tienePermiso(string $permiso): bool
    {
        return DB::table('rol_permiso as rp')
            ->join(
                'permisos as p',
                'rp.permiso_id',
                '=',
                'p.id_permiso'
            )
            ->where('rp.rol_id', $this->rol_id)
            ->where('p.clave', $permiso)
            ->exists();
    }
}
