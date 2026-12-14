<?php

namespace App\Http\Controllers;

use App\Models\Equipo;
use App\Models\Prestamos;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use App\Services\ServicioBitacora;

class PrestamoController extends Controller
{
    // Mostrar préstamos registrados
    public function index(): View
    {
        /** @var \App\Models\Usuario $usuario */
        $usuario = Auth::user();

        abort_unless(
            $usuario && $usuario->tienePermiso('prestamos.ver'),
            403
        );

        $puedeCrear = $usuario->tienePermiso('prestamos.crear');
        $puedeDevolver = $usuario->tienePermiso('prestamos.devolver');

        $this->actualizarRetrasos();

        $prestamos = Prestamos::with([
            'usuario',
            'operador',
            'detalles.equipo'
        ])
            ->orderByDesc('id_prestamo')
            ->paginate(10);

        return view('prestamos.index', compact(
            'prestamos',
            'puedeCrear',
            'puedeDevolver'
        ));
    }

    private function actualizarRetrasos(): void
    {
        Prestamos::where('estado', 'prestado')
            ->whereNull('fecha_devolucion')
            ->where('fecha_limite', '<', now())
            ->update([
                'estado' => 'retrasado'
            ]);
    }

    // Mostrar formulario de registro
    public function create(): View
    {
        /** @var Usuario|null $operador */
        $operador = Auth::user();
        abort_unless($operador && $operador->tienePermiso('prestamos.crear'), 403);

        $usuarios = Usuario::where('activo', 1)
            ->orderBy('nombre')
            ->get();

        $equipos = Equipo::with('categoria')
            ->disponibles()
            ->whereDoesntHave('prestamos', fn ($query) => $query->activos())
            ->whereHas('categoria', fn ($query) => $query->whereNull('eliminado_en'))
            ->orderBy('codigo')
            ->get();

        return view('prestamos.create', compact('usuarios', 'equipos'));
    }

    // Registrar un préstamo
    public function store(Request $request): RedirectResponse
    {
        /** @var Usuario|null $operador */
        $operador = Auth::user();
        abort_unless($operador && $operador->tienePermiso('prestamos.crear'), 403);

        $datos = $request->validate([
            'usuario_id' => ['required', 'integer', 'exists:usuarios,id'],
            'equipos' => ['required', 'array', 'min:1'],
            'equipos.*.id_equipo' => [
                'required',
                'integer',
                'distinct',
                'exists:equipos,id_equipo',
            ],
            // Compatibilidad temporal con el formulario anterior.
            'equipos.*.cantidad' => ['sometimes', 'integer', 'in:1'],
        ]);

        DB::transaction(function () use ($datos) {
            $usuario = Usuario::where('activo', 1)
                ->where('id', $datos['usuario_id'])
                ->lockForUpdate()
                ->first();

            if (!$usuario) {
                throw ValidationException::withMessages([
                    'usuario_id' => 'El usuario seleccionado no está activo.',
                ]);
            }

            // No permitir préstamos directos a usuarios con retrasos.
            $tieneRetrasos = Prestamos::deUsuario($usuario->id)
                ->retrasados()
                ->exists();

            if ($tieneRetrasos) {
                throw ValidationException::withMessages([
                    'usuario_id' => 'El usuario tiene préstamos retrasados.',
                ]);
            }

            $idsEquipos = collect($datos['equipos'])
                ->pluck('id_equipo')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values();

            // Bloquear cada equipo físico para evitar préstamos simultáneos.
            $equipos = Equipo::with('categoria')
                ->whereIn('id_equipo', $idsEquipos)
                ->orderBy('id_equipo')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_equipo');

            if ($equipos->count() !== $idsEquipos->count()) {
                throw ValidationException::withMessages([
                    'equipos' => 'Uno o más equipos ya no están disponibles.',
                ]);
            }

            $diasMaximos = [];

            foreach ($datos['equipos'] as $detalle) {
                $equipo = $equipos->get((int) $detalle['id_equipo']);

                if (
                    $equipo->eliminado_en !== null ||
                    $equipo->nombre_estado !== 'Disponible' ||
                    $equipo->prestamos()->activos()->exists()
                ) {
                    throw ValidationException::withMessages([
                        'equipos' => "El equipo {$equipo->codigo} no se encuentra disponible para préstamo.",
                    ]);
                }

                if (!$equipo->categoria || $equipo->categoria->eliminado_en !== null) {
                    throw ValidationException::withMessages([
                        'equipos' => "La categoría de {$equipo->codigo} no está disponible.",
                    ]);
                }

                $diasMaximos[] = (int) $equipo->categoria->dias_max_prestamo;
            }

            if (empty($diasMaximos) || min($diasMaximos) < 1) {
                throw ValidationException::withMessages([
                    'equipos' => 'Las categorías seleccionadas no tienen un plazo de préstamo válido.',
                ]);
            }

            // Se aplica el plazo más corto de las categorías seleccionadas.
            $diasPrestamo = min($diasMaximos);
            $fechaEntrega = now();

            $prestamo = Prestamos::create([
                'usuario_id' => $datos['usuario_id'],
                'operador_id' => Auth::id(),
                'fecha_entrega' => $fechaEntrega,
                'fecha_limite' => $fechaEntrega->copy()->addDays($diasPrestamo),
                'estado' => 'prestado',
            ]);

            foreach ($datos['equipos'] as $detalle) {
                $equipo = $equipos->get((int) $detalle['id_equipo']);

                $prestamo->equipos()->attach($equipo->id_equipo, [
                    'cantidad' => 1,
                ]);

                $equipo->nombre_estado = 'Prestado';
                $equipo->save();
            }
            

            // Registrar creación en bitácora
            ServicioBitacora::registrar(
                Auth::id(),
                'CREAR',
                'prestamos',
                $prestamo->id_prestamo,
                null,
                [
                    'usuario_id' => $prestamo->usuario_id,
                    'operador_id' => $prestamo->operador_id,
                    'fecha_entrega' => $prestamo->fecha_entrega,
                    'fecha_limite' => $prestamo->fecha_limite,
                    'estado' => $prestamo->estado,
                    'equipos' => $idsEquipos->all()
                ]
            );

        }, 3);

        return redirect()->route('prestamos.index')
            ->with('success', 'Préstamo registrado correctamente.');
    }

    // Registrar la devolución de un préstamo
    public function devolver(int $prestamo): RedirectResponse
    {
        /** @var Usuario|null $operador */
        $operador = Auth::user();
        abort_unless($operador && $operador->tienePermiso('prestamos.devolver'), 403);

        DB::transaction(function () use ($prestamo) {
            $registro = Prestamos::where('id_prestamo', $prestamo)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $registro->fecha_devolucion !== null ||
                !in_array($registro->estado, ['prestado', 'retrasado'])
            ) {
                throw ValidationException::withMessages([
                    'prestamo' => 'Este préstamo ya fue devuelto o no se encuentra activo.',
                ]);
            }

            $detalles = DB::table('prestamo_detalle')
                ->where('prestamo_id', $registro->id_prestamo)
                ->get();

            $idsEquipos = $detalles->pluck('equipo_id')->sort()->values();

            $equipos = Equipo::whereIn('id_equipo', $idsEquipos)
                ->orderBy('id_equipo')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_equipo');

            foreach ($detalles as $detalle) {
                $equipo = $equipos->get($detalle->equipo_id);

                if (!$equipo) {
                    throw ValidationException::withMessages([
                        'prestamo' => 'No se encontró uno de los equipos asociados al préstamo.',
                    ]);
                }

                // No sobrescribir mantenimiento ni reactivar equipos eliminados.
                $otroPrestamoActivo = $equipo->prestamos()
                    ->activos()
                    ->where('prestamos.id_prestamo', '!=', $registro->id_prestamo)
                    ->exists();

                if (
                    $equipo->nombre_estado === 'Prestado' &&
                    $equipo->eliminado_en === null &&
                    !$otroPrestamoActivo
                ) {
                    $equipo->nombre_estado = 'Disponible';
                    $equipo->save();
                }
            }

            // Guardar valores anteriores
            $valoresAntes = [
                'estado' => $registro->estado,
                'fecha_devolucion' => $registro->fecha_devolucion
            ];

            // Actualizar préstamo
            $registro->fecha_devolucion = now();
            $registro->estado = 'devuelto';
            $registro->save();

            // Registrar devolución en bitácora
            ServicioBitacora::registrar(
                Auth::id(),
                'DEVOLVER',
                'prestamos',
                $registro->id_prestamo,
                $valoresAntes,
                [
                    'estado' => $registro->estado,
                    'fecha_devolucion' => $registro->fecha_devolucion,
                    'equipos' => $idsEquipos->all()
                ]
            );
        }, 3);

        return redirect()->route('prestamos.index')
            ->with('success', 'Devolución registrada correctamente.');
    }

    public function exportarCsv()
    {
        $usuario = Auth::user();

        abort_unless(
            $usuario && $usuario->tienePermiso('prestamos.ver'),
            403
        );

        // Consultar préstamos y relaciones
        $prestamos = Prestamos::with([
            'usuario',
            'operador',
            'equipos.categoria'
        ])
            ->orderByDesc('id_prestamo')
            ->get();

        $nombreArchivo = 'prestamos_'
            . now()->format('Ymd_His') . '.csv';

        // Registrar exportación en bitácora
        ServicioBitacora::registrar(
            $usuario->id,
            'EXPORTAR_CSV',
            'prestamos',
            null,
            null,
            [
                'cantidad_registros' => $prestamos->count(),
                'archivo' => $nombreArchivo
            ]
        );

        return response()->streamDownload(function () use ($prestamos) {

            $salida = fopen('php://output', 'w');

            fwrite($salida, "\xEF\xBB\xBF");

            // Encabezados
            fputcsv($salida, [
                'ID',
                'Usuario',
                'Operador',
                'Equipos',
                'Categorías',
                'Fecha de entrega',
                'Fecha límite',
                'Fecha de devolución',
                'Estado'
            ], ';', '"', '');

            foreach ($prestamos as $prestamo) {

                $equipos = $prestamo->equipos
                    ->pluck('codigo')
                    ->implode(', ');

                $categorias = $prestamo->equipos
                    ->map(function ($equipo) {
                        return $equipo->categoria->categoria_nombre
                            ?? 'Sin categoría';
                    })
                    ->unique()
                    ->implode(', ');

                $fila = [
                    $prestamo->id_prestamo,
                    $prestamo->usuario->nom_usuario ?? '',
                    $prestamo->operador->nom_usuario ?? '',
                    $equipos,
                    $categorias,
                    $prestamo->fecha_entrega,
                    $prestamo->fecha_limite,
                    $prestamo->fecha_devolucion ?? '',
                    $prestamo->estado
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
