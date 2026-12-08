<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prestamos extends Model
{
    protected $table = 'prestamos';

    protected $primaryKey = 'id_prestamo';

    public $timestamps = false;

    public $incrementing = true;

    protected $fillable = [
        'usuario_id',
        'operador_id',
        'fecha_entrega',
        'fecha_limite',
        'fecha_devolucion',
        'estado',
    ];

    protected $casts = [
        'fecha_entrega' => 'datetime',
        'fecha_limite' => 'datetime',
        'fecha_devolucion' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'id');
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'operador_id', 'id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PrestamoDetalle::class, 'prestamo_id', 'id_prestamo');
    }

    public function equipos()
    {
        return $this->belongsToMany(Equipo::class, 'prestamo_detalle', 'prestamo_id', 'equipo_id' )->withPivot('cantidad');
    }
}
