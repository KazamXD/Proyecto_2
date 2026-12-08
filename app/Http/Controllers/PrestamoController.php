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

class PrestamoController extends Controller
{
    // Mostrar préstamos registrados
    public function index()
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
        abort_unless(Auth::user()?->tienePermiso('prestamos.crear'), 403);

        $usuarios = Usuario::where('activo', 1)
            ->orderBy('nombre')
            ->get();

        $equipos = Equipo::with('categoria')
            ->whereNull('eliminado_en')
            ->where('nombre_estado', 'Disponible')
            ->whereHas('categoria', fn ($query) => $query->whereNull('eliminado_en'))
            ->orderBy('codigo')
            ->get();

        return view('prestamos.create', compact('usuarios', 'equipos'));
    }

    // Registrar un préstamo
    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->tienePermiso('prestamos.crear'), 403);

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
            $tieneRetrasos = Prestamos::where('usuario_id', $usuario->id)
                ->whereNull('fecha_devolucion')
                ->where(function ($query) {
                    $query->where('estado', 'retrasado')
                        ->orWhere(function ($query) {
                            $query->where('estado', 'prestado')
                                ->where('fecha_limite', '<', now());
                        });
                })->exists();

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
                    $equipo->nombre_estado !== 'Disponible'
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

                DB::table('prestamo_detalle')->insert([
                    'prestamo_id' => $prestamo->id_prestamo,
                    'equipo_id' => $equipo->id_equipo,
                    'cantidad' => 1,
                ]);

                $equipo->nombre_estado = 'Prestado';
                $equipo->save();
            }
        });

        return redirect()->route('prestamos.index')
            ->with('success', 'Préstamo registrado correctamente.');
    }

    // Registrar la devolución de un préstamo
    public function devolver(int $prestamo): RedirectResponse
    {
        abort_unless(Auth::user()?->tienePermiso('prestamos.devolver'), 403);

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
                if ($equipo->nombre_estado === 'Prestado' && $equipo->eliminado_en === null) {
                    $equipo->nombre_estado = 'Disponible';
                }

                $equipo->save();
            }

            $registro->fecha_devolucion = now();
            $registro->estado = 'devuelto';
            $registro->save();
        });

        return redirect()->route('prestamos.index')
            ->with('success', 'Devolución registrada correctamente.');
    }
}
