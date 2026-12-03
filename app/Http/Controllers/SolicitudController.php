<?php

namespace App\Http\Controllers;

use App\Models\solicitud;
use App\Models\Usuario;
use App\Models\Equipo;
use App\Models\Prestamos;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

use Carbon\CarbonImmutable;
use Throwable;

class SolicitudController extends Controller
{
    public function index()
    {
        $usuarioId = Auth::id();

        // Comprobar permisos
        $puedeVerTodas = Gate::allows('solicitudes.ver_todas');
        $puedeVerPropias = Gate::allows('solicitudes.ver_propias');
        $puedeAprobar = Gate::allows('solicitudes.aprobar');
        $puedeRechazar = Gate::allows('solicitudes.rechazar');
        $puedeCancelar = Gate::allows('solicitudes.cancelar');
        $puedeCrear = Gate::allows('solicitudes.crear');

        // Negar acceso si no tiene permisos de consulta
        abort_unless($puedeVerTodas || $puedeVerPropias, 403);

        // Construir consulta
        $consulta = solicitud::with('usuario')
            ->whereHas('usuario');

        // Si no puede ver todas, mostrar únicamente las propias
        if (!$puedeVerTodas) {
            $consulta->where('usuario_id', $usuarioId);
        }

        // Ejecutar consulta
        $solicitud = $consulta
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
                $fechaMaxima = $fechaInicio->addDays($diasMaximos);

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

                // TODO: Integrar ServicioBitacora aquí.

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
        // Validar identificador de la solicitud
        $datos = $request->validate([
            'solicitud_id' => 'required|integer|min:1'
        ]);

        $solicitudId = $datos['solicitud_id'];

        // Obtener usuario autenticado
        $usuarioId = Auth::id();

        try {

            DB::transaction(function () use (
                $solicitudId,
                $usuarioId
            ) {

                // Consultar y bloquear la solicitud
                $solicitud = solicitudes::where(
                    'id_solicitud', $solicitudId
                )
                    ->lockForUpdate()
                    ->first();

                // Comprobar que existe
                if (!$solicitud) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'La solicitud no existe.'
                    ]);
                }

                // Comprobar que pertenece al usuario autenticado
                if ((int) $solicitud->usuario_id !== (int) $usuarioId) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No puedes cancelar solicitudes de otros usuarios.'
                    ]);
                }

                // Solo cancelar solicitudes pendientes
                if ($solicitud->estado !== 'pendiente') {
                    throw ValidationException::withMessages([
                        'solicitud' => 'Solo puedes cancelar solicitudes pendientes.'
                    ]);
                }

                // Cambiar estado a cancelada
                $solicitud->estado = 'cancelada';

                if (!$solicitud->save()) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No se pudo cancelar la solicitud.'
                    ]);
                }

                // TODO: Integrar ServicioBitacora.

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
}