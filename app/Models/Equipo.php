<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    // Relación con categorías
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(
            Categoria::class,
            'id_categoria',
            'categoria_id'
        );
    }

    // Relación con proveedores
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(
            Proveedor::class,
            'proveedor_id',
            'id_proveedor'
        );
    }

    // Relación con préstamos
    public function prestamos(): BelongsToMany
    {
        return $this->belongsToMany(
            Prestamos::class,
            'prestamo_detalle',
            'equipo_id',
            'prestamo_id'
        )->withPivot('cantidad');
    }

    // Relación con solicitudes
    public function solicitudes(): BelongsToMany
    {
        return $this->belongsToMany(
            Solicitud::class,
            'solicitud_detalle',
            'equipo_id',
            'solicitud_id'
        );
    }

    // Consultar equipos no eliminados
    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereNull('equipos.eliminado_en');
    }

    // Consultar equipos disponibles actualmente
    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->activos()
            ->where('equipos.nombre_estado', 'Disponible');
    }

    // Consultar equipos que pueden solicitarse
    public function scopeSolicitables(Builder $query): Builder
    {
        return $query->activos()
            ->whereIn('equipos.nombre_estado', [
                'Disponible',
                'Prestado'
            ]);
    }
}