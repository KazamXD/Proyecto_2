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
    public function index(): View
    {
        $prestamos = Prestamos::with([
            'usuario',
            'operador',
            'detalles.equipo',
        ])
            ->orderByDesc('fecha_entrega')
            ->paginate(10);

        return view('prestamos.index', compact('prestamos'));
    }

    // Mostrar formulario de registro
    public function create(): View
    {
        $usuarios = Usuario::where('activo', 1)
            ->orderBy('nombre')
            ->get();

        $equipos = Equipo::with('categoria')
            ->whereNull('eliminado_en')
            ->where('nombre_estado', '!=', 'Mantenimiento')
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('codigo')
            ->get();

        return view('prestamos.create', compact('usuarios', 'equipos'));
    }

    // Registrar un préstamo
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'usuario_id' => ['required', 'integer', 'exists:usuarios,id'],
            'equipos' => ['required', 'array', 'min:1'],
            'equipos.*.id_equipo' => [
                'required',
                'integer',
                'distinct',
                'exists:equipos,id_equipo',
            ],
            'equipos.*.cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $usuario = Usuario::where('activo', 1)
            ->find($datos['usuario_id']);

        if (!$usuario) {
            throw ValidationException::withMessages([
                'usuario_id' => 'El usuario seleccionado no está activo.',
            ]);
        }

        DB::transaction(function () use ($datos) {
            $idsEquipos = collect($datos['equipos'])
                ->pluck('id_equipo')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values();

            // Bloquear los registros para evitar prestar unidades simultáneamente.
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
                $cantidad = (int) $detalle['cantidad'];

                if (
                    $equipo->eliminado_en !== null ||
                    $equipo->nombre_estado === 'Mantenimiento'
                ) {
                    throw ValidationException::withMessages([
                        'equipos' => "El equipo {$equipo->codigo} no se encuentra disponible para préstamo.",
                    ]);
                }

                if ($cantidad > $equipo->cantidad_disponible) {
                    throw ValidationException::withMessages([
                        'equipos' => "El equipo {$equipo->codigo} solo tiene {$equipo->cantidad_disponible} unidades disponibles.",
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
                $cantidad = (int) $detalle['cantidad'];

                DB::table('prestamo_detalle')->insert([
                    'prestamo_id' => $prestamo->id_prestamo,
                    'equipo_id' => $equipo->id_equipo,
                    'cantidad' => $cantidad,
                ]);

                $equipo->cantidad_disponible -= $cantidad;
                $equipo->save();
            }
        });

        return redirect()->route('prestamos.index')
            ->with('success', 'Préstamo registrado correctamente.');
    }

    // Registrar la devolución de un préstamo
    public function devolver(int $prestamo): RedirectResponse
    {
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

                $equipo->cantidad_disponible = min(
                    $equipo->cantidad_total,
                    $equipo->cantidad_disponible + $detalle->cantidad
                );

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
