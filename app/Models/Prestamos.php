<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    // Relación con el usuario solicitante
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'usuario_id',
            'id'
        );
    }

    // Relación con el operador
    public function operador(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'operador_id',
            'id'
        );
    }

    // Relación con los detalles del préstamo
    public function detalles(): HasMany
    {
        return $this->hasMany(
            PrestamoDetalle::class,
            'prestamo_id',
            'id_prestamo'
        );
    }

    // Relación con los equipos prestados
    public function equipos(): BelongsToMany
    {
        return $this->belongsToMany(
            Equipo::class,
            'prestamo_detalle',
            'prestamo_id',
            'equipo_id'
        )->withPivot('cantidad');
    }

    // Préstamos pendientes de devolución
    public function scopeActivos(Builder $query): Builder
    {
        return $query
            ->whereNull('prestamos.fecha_devolucion')
            ->whereIn('prestamos.estado', [
                'prestado',
                'retrasado'
            ]);
    }

    // Préstamos retrasados
    public function scopeRetrasados(Builder $query): Builder
    {
        return $query->activos()
            ->where(function (Builder $consulta) {
                $consulta
                    ->where('prestamos.estado', 'retrasado')
                    ->orWhere(
                        'prestamos.fecha_limite',
                        '<',
                        now()
                    );
            });
    }

    // Préstamos devueltos
    public function scopeDevueltos(Builder $query): Builder
    {
        return $query
            ->where('prestamos.estado', 'devuelto');
    }

    // Consultar préstamos de un usuario específico
    public function scopeDeUsuario(
        Builder $query,
        int $usuarioId
    ): Builder {
        return $query->where(
            'prestamos.usuario_id',
            $usuarioId
        );
    }
}