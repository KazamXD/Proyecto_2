<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrestamoDetalle extends Model
{
    protected $table = 'prestamo_detalle';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'prestamo_id',
        'equipo_id',
        'cantidad',
    ];

    protected $casts = [
        'prestamo_id' => 'integer',
        'equipo_id' => 'integer',
        'cantidad' => 'integer',
    ];

    // Relación con el préstamo
    public function prestamo(): BelongsTo
    {
        return $this->belongsTo(
            Prestamos::class,
            'prestamo_id',
            'id_prestamo'
        );
    }

    // Relación con el equipo
    public function equipo(): BelongsTo
    {
        return $this->belongsTo(
            Equipo::class,
            'equipo_id',
            'id_equipo'
        );
    }
}