<?php

namespace App\Http\Controllers;

use App\Models\solicitud;
use App\Models\Usuario;
use App\Models\Equipo;
use App\Models\Prestamos;
use App\Models\Configuracion;
use Carbon\Carbon;
use App\Services\ServicioBitacora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

use Carbon\CarbonImmutable;
use Throwable;

class SolicitudController extends Controller
{
    public function index()
    {
        $usuario = Auth::user();
        $usuarioId = $usuario->id;

        // Comprobar permisos
        $puedeVerTodas = $usuario->tienePermiso('solicitudes.ver_todas');
        $puedeVerPropias = $usuario->tienePermiso('solicitudes.ver_propias');
        $puedeAprobar = $usuario->tienePermiso('solicitudes.aprobar');
        $puedeRechazar = $usuario->tienePermiso('solicitudes.rechazar');
        $puedeCancelar = $usuario->tienePermiso('solicitudes.cancelar');
        $puedeCrear = $usuario->tienePermiso('solicitudes.crear');

        // Negar acceso si no tiene permisos de consulta
        abort_unless($puedeVerTodas || $puedeVerPropias, 403);

        // Construir consulta
        $consulta = Solicitud::with(['usuario', 'equipos.categoria'])
            ->whereHas('usuario');

        // Mostrar únicamente las propias si corresponde
        if (!$puedeVerTodas) {
            $consulta->where('usuario_id', $usuarioId);
        }

        $solicitudes = $consulta
            ->orderByDesc('id_solicitud')
            ->get();

        return view('solicitudes.index', compact(
            'solicitudes',
            'usuarioId',
            'puedeAprobar',
            'puedeRechazar',
            'puedeCancelar',
            'puedeCrear'
        ));
    }

    public function create()
    {
        // Obtener usuario autenticado
        $usuarioId = Auth::id();

        // Comprobar préstamos retrasados
        $tieneRetrasos = Prestamos::where('usuario_id', $usuarioId)
            ->whereNull('fecha_devolucion')
            ->where(function ($query) {
                $query->where('estado', 'retrasado')
                    ->orWhere(function ($query) {
                        $query->where('estado', 'prestado')
                            ->where('fecha_limite', '<', now());
                    });
            })
            ->exists();

        // Consultar equipos que pueden solicitarse
        $equipos = Equipo::join(
            'categorias',
            'equipos.id_categoria',
            '=',
            'categorias.categoria_id'
        )
            ->select(
                'equipos.id_equipo',
                'equipos.codigo',
                'categorias.categoria_nombre',
                'categorias.dias_max_prestamo'
            )
            ->whereNull('equipos.eliminado_en')
            ->whereNull('categorias.eliminado_en')
            ->where('equipos.nombre_estado', '<>', 'Mantenimiento')
            ->orderBy('categorias.categoria_nombre')
            ->orderBy('equipos.codigo')
            ->get();

        // Enviar información a la vista
        return view('solicitudes.create', compact(
            'equipos',
            'tieneRetrasos'
        ));
    }


    public function store(Request $request)
    {
        // Validar los datos recibidos
        $datos = $request->validate([
            'equipos' => 'required|array|min:1|max:30',
            'equipos.*' => 'required|integer|min:1',
            'fecha_inicio' => 'required|date_format:Y-m-d\TH:i|after:now',
            'fecha_fin' => 'required|date_format:Y-m-d\TH:i|after:fecha_inicio'
        ]);

        // Obtener usuario autenticado
        $usuarioId = Auth::id();

        // Eliminar duplicados y ordenar equipos
        $equiposIds = array_values(
            array_unique(array_map('intval', $datos['equipos']))
        );

        sort($equiposIds, SORT_NUMERIC);

        // Convertir fechas
        $fechaInicio = CarbonImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $datos['fecha_inicio'],
            'America/Costa_Rica'
        );

        $fechaFin = CarbonImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $datos['fecha_fin'],
            'America/Costa_Rica'
        );

        try {

            DB::transaction(function () use (
                $usuarioId,
                $equiposIds,
                $fechaInicio,
                $fechaFin
            ) {

                // Verificar y bloquear al usuario
                $usuario = Usuario::where('id', $usuarioId)
                    ->whereNull('desactivado_en')
                    ->lockForUpdate()
                    ->first();

                if (!$usuario) {
                    throw ValidationException::withMessages([
                        'usuario' => 'Usuario no disponible.'
                    ]);
                }

                // Verificar préstamos retrasados
                $tieneRetrasos = Prestamos::where(
                    'usuario_id', $usuarioId
                )
                    ->whereNull('fecha_devolucion')
                    ->where(function ($query) {
                        $query->where('estado', 'retrasado')
                            ->orWhere(function ($query) {
                                $query->where('estado', 'prestado')
                                    ->where('fecha_limite', '<', now());
                            });
                    })
                    ->exists();

                if ($tieneRetrasos) {
                    throw ValidationException::withMessages([
                        'usuario' => 'No puedes solicitar equipos mientras tengas préstamos retrasados.'
                    ]);
                }

                // Consultar equipos y categorías
                $equiposValidos = Equipo::join(
                    'categorias',
                    'equipos.id_categoria',
                    '=',
                    'categorias.categoria_id'
                )
                    ->whereIn('equipos.id_equipo', $equiposIds)
                    ->whereNull('equipos.eliminado_en')
                    ->whereNull('categorias.eliminado_en')
                    ->where('equipos.nombre_estado', '<>', 'Mantenimiento')
                    ->select(
                        'equipos.id_equipo',
                        'categorias.dias_max_prestamo'
                    )
                    ->orderBy('equipos.id_equipo')
                    ->lockForUpdate()
                    ->get();

                // Comprobar equipos válidos
                if ($equiposValidos->count() !== count($equiposIds)) {
                    throw ValidationException::withMessages([
                        'equipos' => 'Uno de los equipos seleccionados no está disponible.'
                    ]);
                }

                // Obtener límite más restrictivo
                $diasMaximos = (int) $equiposValidos
                    ->min('dias_max_prestamo');

                if ($diasMaximos < 1) {
                    throw ValidationException::withMessages([
                        'equipos' => 'Límite de préstamo no válido.'
                    ]);
                }

                // Comprobar duración máxima
                $fechaMaxima = $fechaInicio->copy()->addDays($diasMaximos);
                if ($fechaFin->greaterThan($fechaMaxima)) {
                    throw ValidationException::withMessages([
                        'fecha_fin' => "La solicitud supera el máximo permitido de {$diasMaximos} días."
                    ]);
                }

                // Crear solicitud principal
                $solicitud = solicitud::create([
                    'usuario_id' => $usuarioId,
                    'fecha_inicio' => $fechaInicio->format('Y-m-d H:i:s'),
                    'fecha_fin' => $fechaFin->format('Y-m-d H:i:s'),
                    'estado' => 'pendiente'
                ]);

                // Registrar equipos solicitados
                $solicitud->equipos()->attach($equiposIds);

                // Integrar ServicioBitacora
                ServicioBitacora::registrar(
                    $usuarioId,
                    'CREAR',
                    'solicitudes',
                    $solicitud->id_solicitud,
                    null,
                    [
                        'usuario_id' => $usuarioId,
                        'fecha_inicio' => $solicitud->fecha_inicio,
                        'fecha_fin' => $solicitud->fecha_fin,
                        'estado' => $solicitud->estado,
                        'equipos' => $equiposIds
                    ]
                );

            });

            return back()->with(
                'success',
                'Solicitud creada correctamente.'
            );

        } catch (ValidationException $e) {

            throw $e;

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'sistema' => 'Ocurrió un error al crear la solicitud.'
                ]);
        }
    }

    public function cancelar(Request $request)
    {
        // Validar el ID de la solicitud
        $datos = $request->validate([
            'solicitud_id' => 'required|integer|min:1'
        ]);

        $solicitudId = $datos['solicitud_id'];
        $usuarioId = Auth::id();

        try {

            DB::transaction(function () use (
                $solicitudId,
                $usuarioId
            ) {

                // Consultar y bloquear la solicitud
                $solicitud = Solicitud::where(
                    'id_solicitud', $solicitudId
                )
                    ->lockForUpdate()
                    ->first();

                // Verificar que existe
                if (!$solicitud) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'La solicitud no existe.'
                    ]);
                }

                // Verificar que pertenece al usuario
                if ((int) $solicitud->usuario_id !== (int) $usuarioId) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No puedes cancelar solicitudes de otros usuarios.'
                    ]);
                }

                // Verificar el estado
                if ($solicitud->estado !== 'pendiente') {
                    throw ValidationException::withMessages([
                        'solicitud' => 'Solo puedes cancelar solicitudes pendientes.'
                    ]);
                }

                // Obtener la configuración de cancelación
                $configuracion = Configuracion::findOrFail(1);

                $minutos = $configuracion->cancelacion_minutos;

                // Obtener la fecha de inicio de la solicitud
                $fechaInicio = Carbon::parse(
                    $solicitud->fecha_inicio,
                    'America/Costa_Rica'
                );

                // Calcular la fecha límite de cancelación
                $fechaLimite = $fechaInicio->copy()->subMinutes($minutos);

                // Validar la anticipación requerida
                if (now('America/Costa_Rica')->gt($fechaLimite)) {
                    throw ValidationException::withMessages([
                        'cancelacion' => "Debe cancelar la solicitud con al menos "
                            . $minutos . " minutos de anticipación."
                    ]);
                }

                // Actualizar estado
                $solicitud->estado = 'cancelada';

                if (!$solicitud->save()) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No se pudo cancelar la solicitud.'
                    ]);
                }

                // Integrar ServicioBitacora.
                ServicioBitacora::registrar(
                    $usuarioId,
                    'cancelar',
                    'solicitudes',
                    $solicitudId,
                    ['estado' => 'pendiente'],
                    ['estado' => 'cancelada']
                );

            });

            return redirect()
                ->route('solicitudes.index')
                ->with('success', 'Solicitud cancelada correctamente.');

        } catch (ValidationException $e) {

            throw $e;

        } catch (Throwable $e) {

            report($e);

            return back()->withErrors([
                'sistema' => 'Ocurrió un error al cancelar la solicitud.'
            ]);
        }
    }

    public function rechazar(Request $request)
    {
        $datos = $request->validate([
            'solicitud_id' => 'required|integer|min:1',
            'motivo_rechazo' => 'required|string|max:255'
        ]);

        $solicitudId = $datos['solicitud_id'];
        $usuarioId = Auth::id();
        $motivo = $datos['motivo_rechazo'];

        try {

            DB::transaction(function () use (
                $solicitudId,
                $usuarioId,
                $motivo
            ) {

                // Consultar y bloquear la solicitud
                $solicitud = Solicitud::where(
                    'id_solicitud', $solicitudId
                )
                    ->lockForUpdate()
                    ->first();

                // Verificar que existe
                if (!$solicitud) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'La solicitud no existe.'
                    ]);
                }

                // Verificar el estado
                if ($solicitud->estado !== 'pendiente') {
                    throw ValidationException::withMessages([
                        'solicitud' => 'Solo puedes rechazar solicitudes pendientes.'
                    ]);
                }

                // Actualizar la solicitud
                $solicitud->estado = 'rechazada';
                $solicitud->revisado_por = $usuarioId;
                $solicitud->fecha_revision = now();
                $solicitud->motivo_rechazo = $motivo;

                if (!$solicitud->save()) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No se pudo rechazar la solicitud.'
                    ]);
                }

                // Registrar en bitácora
                ServicioBitacora::registrar(
                    $usuarioId,
                    'RECHAZAR',
                    'solicitudes',
                    $solicitudId,
                    ['estado' => 'pendiente'],
                    [
                        'estado' => 'rechazada',
                        'revisado_por' => $usuarioId,
                        'fecha_revision' => $solicitud->fecha_revision,
                        'motivo_rechazo' => $motivo
                    ]
                );

            });

            return redirect()
                ->route('solicitudes.index')
                ->with('success', 'Solicitud rechazada correctamente.');

        } catch (ValidationException $e) {

            throw $e;

        } catch (Throwable $e) {

            report($e);

            return back()->withErrors([
                'sistema' => 'Ocurrió un error al rechazar la solicitud.'
            ]);
        }
    }

    public function aprobar(Request $request)
    {
        $datos = $request->validate([
            'solicitud_id' => 'required|integer|min:1'
        ]);

        $solicitudId = $datos['solicitud_id'];
        $usuarioId = Auth::id();

        try {

            DB::transaction(function () use (
                $solicitudId,
                $usuarioId
            ) {

                // Consultar y bloquear la solicitud
                $solicitud = Solicitud::where(
                    'id_solicitud', $solicitudId
                )
                    ->lockForUpdate()
                    ->first();

                if (!$solicitud) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'La solicitud no existe.'
                    ]);
                }

                // Verificar el estado
                if ($solicitud->estado !== 'pendiente') {
                    throw ValidationException::withMessages([
                        'solicitud' => 'Solo puedes aprobar solicitudes pendientes.'
                    ]);
                }

                // Verificar que la solicitud no haya vencido
                if ($solicitud->fecha_inicio->lte(now())) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'La fecha de inicio de la solicitud ya pasó.'
                    ]);
                }

                            // Obtener los equipos solicitados
                $equiposIds = $solicitud->equipos()
                    ->pluck('equipos.id_equipo')
                    ->sort()
                    ->values()
                    ->all();

                if (empty($equiposIds)) {
                    throw ValidationException::withMessages([
                        'equipos' => 'La solicitud no contiene equipos.'
                    ]);
                }

                // Verificar y bloquear los equipos
                $equiposValidos = Equipo::solicitables()
                    ->whereIn('equipos.id_equipo', $equiposIds)
                    ->whereHas('categoria', function ($query) {
                        $query->whereNull('categorias.eliminado_en');
                    })
                    ->orderBy('equipos.id_equipo')
                    ->lockForUpdate()
                    ->get();

                if ($equiposValidos->count() !== count($equiposIds)) {
                    throw ValidationException::withMessages([
                        'equipos' => 'Uno de los equipos ya no está disponible.'
                    ]);
                }

                            // Comprobar préstamos incompatibles
                $conflictoPrestamo = Prestamos::activos()
                    ->whereHas('equipos', function ($query) use ($equiposIds) {
                        $query->whereIn('equipos.id_equipo', $equiposIds);
                    })
                    ->where(function ($query) use ($solicitud) {
                        $query->where('estado', 'retrasado')
                            ->orWhere('fecha_limite', '<', now())
                            ->orWhere(function ($query) use ($solicitud) {
                                $query
                                    ->where('fecha_entrega', '<', $solicitud->fecha_fin)
                                    ->where('fecha_limite', '>', $solicitud->fecha_inicio);
                            });
                    })
                    ->lockForUpdate()
                    ->first();

                if ($conflictoPrestamo) {
                    throw ValidationException::withMessages([
                        'equipos' => 'Existe un préstamo activo incompatible con la solicitud.'
                    ]);
                }

                // Comprobar solicitudes aprobadas incompatibles
                $conflictoSolicitud = Solicitud::where(
                    'estado', 'aprobada'
                )
                    ->where('id_solicitud', '<>', $solicitudId)
                    ->where('fecha_inicio', '<', $solicitud->fecha_fin)
                    ->where('fecha_fin', '>', $solicitud->fecha_inicio)
                    ->whereHas('equipos', function ($query) use ($equiposIds) {
                        $query->whereIn('equipos.id_equipo', $equiposIds);
                    })
                    ->lockForUpdate()
                    ->first();

                if ($conflictoSolicitud) {
                    throw ValidationException::withMessages([
                        'equipos' => 'Existe otra solicitud aprobada para el mismo equipo y período.'
                    ]);
                }
                            // Actualizar la solicitud
                $solicitud->estado = 'aprobada';
                $solicitud->revisado_por = $usuarioId;
                $solicitud->fecha_revision = now();
                $solicitud->motivo_rechazo = null;

                if (!$solicitud->save()) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No se pudo aprobar la solicitud.'
                    ]);
                }

                // Registrar en bitácora
                ServicioBitacora::registrar(
                    $usuarioId,
                    'APROBAR',
                    'solicitudes',
                    $solicitudId,
                    ['estado' => 'pendiente'],
                    [
                        'estado' => 'aprobada',
                        'revisado_por' => $usuarioId,
                        'fecha_revision' => $solicitud->fecha_revision,
                        'equipos' => $equiposIds
                    ]
                );

            });

            return redirect()
                ->route('solicitudes.index')
                ->with('success', 'Solicitud aprobada correctamente.');

        } catch (ValidationException $e) {

            throw $e;

        } catch (Throwable $e) {

            report($e);

            return back()->withErrors([
                'sistema' => 'Ocurrió un error al aprobar la solicitud.'
            ]);
        }
    }

    public function exportarCsv()
    {
        $usuario = Auth::user();

        // Comprobar permisos de consulta
        $puedeVerTodas = $usuario->tienePermiso('solicitudes.ver_todas');
        $puedeVerPropias = $usuario->tienePermiso('solicitudes.ver_propias');

        abort_unless($puedeVerTodas || $puedeVerPropias, 403);

        // Consultar solicitudes y sus relaciones
        $consulta = Solicitud::with([
            'usuario',
            'equipos.categoria',
            'revisor'
        ])->whereHas('usuario');

        // Exportar únicamente las propias si corresponde
        if (!$puedeVerTodas) {
            $consulta->where('usuario_id', $usuario->id);
        }

        $solicitudes = $consulta
            ->orderByDesc('id_solicitud')
            ->get();

        $nombreArchivo = 'solicitudes_' 
            . now()->format('Ymd_His') . '.csv';

        // Registrar exportación en bitácora
        ServicioBitacora::registrar(
            $usuario->id,
            'EXPORTAR_CSV',
            'solicitudes',
            null,
            null,
            [
                'cantidad_registros' => $solicitudes->count(),
                'archivo' => $nombreArchivo
            ]
        );

        return response()->streamDownload(function () use ($solicitudes) {

            $salida = fopen('php://output', 'w');

            fwrite($salida, "\xEF\xBB\xBF");

            // Encabezados del CSV
            fputcsv($salida, [
                'ID',
                'Usuario',
                'Equipos',
                'Categorías',
                'Fecha de solicitud',
                'Fecha de inicio',
                'Fecha de fin',
                'Estado',
                'Revisado por',
                'Fecha de revisión',
                'Motivo del rechazo'
            ], ';', '"', '');

            // Exportar cada solicitud
            foreach ($solicitudes as $solicitud) {

                $equipos = $solicitud->equipos
                    ->pluck('codigo')
                    ->implode(', ');

                $categorias = $solicitud->equipos
                    ->map(function ($equipo) {
                        return $equipo->categoria->categoria_nombre
                            ?? 'Sin categoría';
                    })
                    ->unique()
                    ->implode(', ');

                $fila = [
                    $solicitud->id_solicitud,
                    $solicitud->usuario->nom_usuario,
                    $equipos,
                    $categorias,
                    $solicitud->fecha_solicitud,
                    $solicitud->fecha_inicio,
                    $solicitud->fecha_fin,
                    $solicitud->estado,
                    $solicitud->revisor->nom_usuario ?? '',
                    $solicitud->fecha_revision ?? '',
                    $solicitud->motivo_rechazo ?? ''
                ];

                // Prevenir inyección de fórmulas CSV
                $fila = array_map(function ($valor) {
                    $valor = (string) $valor;

                    if (preg_match('/^(?:\s*[=+\-@]|\t|\r|\n)/u', $valor)) {
                        return "'" . $valor;
                    }

                    return $valor;
                }, $fila);

                fputcsv($salida, $fila, ';', '"', '');
            }

            fclose($salida);

        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store'
        ]);
    }
}