<?php

namespace App\Models;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Equipo extends Model
{
    protected $table = 'equipos';

    protected $primaryKey = 'id_equipo';

    public $timestamps = false;

    protected $fillable = [
        'id_categoria',
        'proveedor_id',
        'codigo',
        'nombre_estado',
        'ruta_imagen',
        'eliminado_en',
    ];

    protected $casts = [
        'eliminado_en' => 'datetime',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(
            Categoria::class,
            'id_categoria',
            'categoria_id'
        );
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(
            Proveedor::class,
            'proveedor_id',
            'id_proveedor'
        );
    }

    public function prestamos()
    {
        return $this->belongsToMany(
            Prestamos::class,
            'prestamo_detalle',
            'equipo_id',
            'prestamo_id'
        )->withPivot('cantidad');
    }
}
