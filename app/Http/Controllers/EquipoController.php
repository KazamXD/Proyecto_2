<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Equipo;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use App\Services\ServicioBitacora;

class EquipoController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = $request->input('buscar');

        $equipos = Equipo::with(['categoria', 'proveedor'])
            ->activos()
            ->when($buscar, function ($query, $buscar) {
                $query->where(function ($consulta) use ($buscar) {
                    $consulta->where('codigo', 'LIKE', "%{$buscar}%")
                        ->orWhere('nombre_estado', 'LIKE', "%{$buscar}%")
                        ->orWhereHas('categoria', function ($categoria) use ($buscar) {
                            $categoria->where('categoria_nombre', 'LIKE', "%{$buscar}%")
                                ->whereNull('eliminado_en');
                        })
                        ->orWhereHas('proveedor', function ($proveedor) use ($buscar) {
                            $proveedor->where('nombre', 'LIKE', "%{$buscar}%")
                                ->whereNull('eliminado_en');
                        });
                });
            })
            ->orderBy('codigo')
            ->paginate(10)
            ->withQueryString();

        $permisos = DB::table('rol_permiso as rp')
            ->join('permisos as p', 'rp.permiso_id', '=', 'p.id_permiso')
            ->where('rp.rol_id', Auth::user()->rol_id)
            ->pluck('p.clave')
            ->all();

        return view('equipos.index', compact('equipos', 'buscar', 'permisos'));
    }

    public function create(): View
    {
        $categorias = Categoria::whereNull('eliminado_en')
            ->orderBy('categoria_nombre')
            ->get();

        $proveedores = Proveedor::whereNull('eliminado_en')
            ->orderBy('nombre')
            ->get();

        return view('equipos.create', compact('categorias', 'proveedores'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_categoria' => [
                'required',
                'integer',
                Rule::exists('categorias', 'categoria_id')
                    ->whereNull('eliminado_en'),
            ],
            'proveedor_id' => [
                'nullable',
                'integer',
                Rule::exists('proveedores', 'id_proveedor')
                    ->whereNull('eliminado_en'),
            ],
            'codigo' => ['required', 'string', 'max:30', 'unique:equipos,codigo'],
            'nombre_estado' => ['required', Rule::in(['Disponible', 'Mantenimiento'])],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('imagen')) {
            $datos['ruta_imagen'] = $request->file('imagen')->store('equipos', 'privado');
        }

        unset($datos['imagen']);

        DB::transaction(function () use ($datos) {
            $equipo = Equipo::create($datos);
            ServicioBitacora::registrar(
                Auth::id(),
                'CREAR',
                'equipos',
                $equipo->id_equipo,
                null,
                $equipo->toArray()
            );
        });

        return redirect()->route('equipos.index')
            ->with('success', 'Equipo registrado correctamente.');
    }

    public function edit(int $equipo): View
    {
        $equipo = Equipo::activos()
            ->findOrFail($equipo);

        $categorias = Categoria::whereNull('eliminado_en')
            ->orderBy('categoria_nombre')
            ->get();

        $proveedores = Proveedor::whereNull('eliminado_en')
            ->orderBy('nombre')
            ->get();

        return view('equipos.edit', compact('equipo', 'categorias', 'proveedores'));
    }

    public function update(Request $request, int $equipo): RedirectResponse
    {
        $equipo = Equipo::activos()
            ->findOrFail($equipo);

        $datos = $request->validate([
            'id_categoria' => [
                'required',
                'integer',
                Rule::exists('categorias', 'categoria_id')
                    ->whereNull('eliminado_en'),
            ],
            'proveedor_id' => [
                'nullable',
                'integer',
                Rule::exists('proveedores', 'id_proveedor')
                    ->whereNull('eliminado_en'),
            ],
            'codigo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('equipos', 'codigo')
                    ->ignore($equipo->id_equipo, 'id_equipo'),
            ],
            'nombre_estado' => ['required', Rule::in(['Disponible', 'Mantenimiento', 'Prestado'])],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $resultado = DB::transaction(function () use ($request, $equipo, $datos) {
            $equipo = Equipo::activos()
                ->lockForUpdate()
                ->findOrFail($equipo->id_equipo);

            // El estado Prestado se controla desde el módulo de préstamos.
            $tienePrestamoActivo = $equipo->prestamos()->activos()->exists();

            if ($tienePrestamoActivo && $datos['nombre_estado'] !== 'Prestado') {
                return back()->withErrors([
                    'nombre_estado' => 'No se puede cambiar el estado de un equipo con un préstamo activo.',
                ])->withInput();
            }

            if (!$tienePrestamoActivo && $datos['nombre_estado'] === 'Prestado') {
                return back()->withErrors([
                    'nombre_estado' => 'El estado Prestado requiere registrar un préstamo.',
                ])->withInput();
            }

            unset($datos['imagen']);

            $imagenAnterior = null;

            if ($request->hasFile('imagen')) {
                $imagenAnterior = $equipo->ruta_imagen;
                $datos['ruta_imagen'] = $request->file('imagen')->store('equipos', 'privado');
            }

            // Guardar valores anteriores
            $valoresAntes = $equipo->toArray();
            // Actualizar equipo
            $equipo->update($datos);
            // Registrar en bitácora
            ServicioBitacora::registrar(
                Auth::id(),
                'EDITAR',
                'equipos',
                $equipo->id_equipo,
                $valoresAntes,
                $equipo->toArray()
            );
            return $imagenAnterior;
        });

        if ($resultado instanceof RedirectResponse) {
            return $resultado;
        }

        if ($resultado && str_starts_with($resultado, 'equipos/')) {
            Storage::disk('privado')->delete($resultado);
        }

        return redirect()->route('equipos.index')
            ->with('success', 'Equipo actualizado correctamente.');
    }

    public function destroy(int $equipo): RedirectResponse
    {
        return DB::transaction(function () use ($equipo) {
            $equipo = Equipo::activos()
                ->lockForUpdate()
                ->findOrFail($equipo);

            if ($equipo->prestamos()->activos()->exists()) {
                return redirect()->route('equipos.index')
                    ->with('error', 'No se puede eliminar el equipo porque tiene un préstamo activo o retrasado.');
            }

            // Guardar valores anteriores
            $valoresAntes = $equipo->toArray();

            $equipo->update([
                'eliminado_en' => now(),
            ]);

            // Registrar en bitácora
            ServicioBitacora::registrar(
                Auth::id(),
                'ELIMINAR',
                'equipos',
                $equipo->id_equipo,
                $valoresAntes,
                $equipo->toArray()
            );

            return redirect()->route('equipos.index')
                ->with('success', 'Equipo eliminado correctamente.');
        });
    } public function exportarCsv()
    {
        $equipos = Equipo::with(['categoria', 'proveedor'])
            ->activos()
            ->orderBy('codigo')
            ->get();

        $nombreArchivo = 'equipos_' . now()->format('Ymd_His') . '.csv';

        ServicioBitacora::registrar(
            Auth::id(),
            'EXPORTAR_CSV',
            'equipos',
            null,
            null,
            [
                'cantidad_registros' => $equipos->count(),
                'archivo' => $nombreArchivo
            ]
        );

        return response()->streamDownload(function () use ($equipos) {
            $salida = fopen('php://output', 'w');

            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'ID',
                'Código',
                'Categoría',
                'Proveedor',
                'Estado',
            ], ';');

            foreach ($equipos as $equipo) {
                fputcsv($salida, [
                    $equipo->id_equipo,
                    $equipo->codigo,
                    $equipo->categoria->categoria_nombre ?? 'Sin categoría',
                    $equipo->proveedor->nombre ?? 'Sin proveedor',
                    $equipo->nombre_estado,
                ], ';', '"', '');
            }

            fclose($salida);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // Mostrar imagen privada del equipo.
    public function imagen(int $equipo)
    {
        $registro = Equipo::whereNull('eliminado_en')
            ->findOrFail($equipo);

        $ruta = $registro->ruta_imagen;

        // Validar que corresponda a una imagen de equipos.
        abort_unless(
            is_string($ruta) &&
            preg_match(
                '~\Aequipos/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)\z~i',
                $ruta
            ),
            404
        );

        $disco = Storage::disk('privado');

        // Comprobar que exista el archivo.
        abort_unless($disco->exists($ruta), 404);

        // Servir la imagen sin permitir almacenamiento en caché.
        return $disco->response($ruta, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
