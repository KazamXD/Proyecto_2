<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\ServicioBitacora;

class ProveedorController extends Controller
{
    // Mostrar proveedores activos.
    public function index(Request $request): View
    {
        $buscar = $request->input('buscar');

        $proveedores = Proveedor::whereNull('eliminado_en')
            ->when($buscar, function ($query, $buscar) {
                $query->where(function ($consulta) use ($buscar) {
                    $consulta->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('nombre_contacto', 'like', "%{$buscar}%")
                        ->orWhere('telefono', 'like', "%{$buscar}%")
                        ->orWhere('email', 'like', "%{$buscar}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $permisos = DB::table('rol_permiso as rp')
            ->join('permisos as p', 'rp.permiso_id', '=', 'p.id_permiso')
            ->where('rp.rol_id', Auth::user()->rol_id)
            ->pluck('p.clave')
            ->all();

        return view('proveedores.index', compact('proveedores', 'buscar', 'permisos'));
    }

    // Mostrar formulario de creación.
    public function create(): View
    {
        return view('proveedores.create');
    }

    // Guardar proveedor.
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:150',
            'nombre_contacto' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'direccion' => 'nullable|string',
            'informacion_general' => 'nullable|string',
        ]);

        DB::transaction(function () use ($datos) {
        $proveedor = Proveedor::create($datos);
        ServicioBitacora::registrar(
            Auth::id(),
            'CREAR',
            'proveedores',
            $proveedor->id_proveedor,
            null,
            $proveedor->toArray()
        );
        });
        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor registrado correctamente.');
    }

    // Mostrar formulario de edición.
    public function edit(int $id): View
    {
        $proveedor = Proveedor::whereNull('eliminado_en')->findOrFail($id);

        return view('proveedores.edit', compact('proveedor'));
    }

    // Actualizar proveedor.
    public function update(Request $request, int $id): RedirectResponse
    {
        $proveedor = Proveedor::whereNull('eliminado_en')->findOrFail($id);

        $datos = $request->validate([
            'nombre' => 'required|string|max:150',
            'nombre_contacto' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'direccion' => 'nullable|string',
            'informacion_general' => 'nullable|string',
        ]);

        DB::transaction(function () use ($proveedor, $datos) {
        $valoresAntes = $proveedor->toArray();
        $proveedor->update($datos);
        ServicioBitacora::registrar(
            Auth::id(),
            'EDITAR',
            'proveedores',
            $proveedor->id_proveedor,
            $valoresAntes,
            $proveedor->toArray()
        );
        });
        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor actualizado correctamente.');
    }

    // Eliminar proveedor lógicamente.
    public function destroy(int $id): RedirectResponse
    {
        DB::transaction(function () use ($id) {
        $proveedor = Proveedor::whereNull('eliminado_en')
            ->lockForUpdate()
            ->findOrFail($id);
        $valoresAntes = $proveedor->toArray();

        $proveedor->update([
            'eliminado_en' => now(),
        ]);

        ServicioBitacora::registrar(
            Auth::id(),
            'ELIMINAR',
            'proveedores',
            $proveedor->id_proveedor,
            $valoresAntes,
            $proveedor->toArray()
        );
         });
        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor eliminado correctamente.');
    }

      // Exportar proveedores a CSV.
    public function exportarCsv()
    {
        
        $proveedores = Proveedor::whereNull('eliminado_en')
            ->orderBy('nombre')
            ->get();

        $nombreArchivo = 'proveedores_' . now()->format('Ymd_His') . '.csv';

        ServicioBitacora::registrar(
            Auth::id(),
            'EXPORTAR_CSV',
            'proveedores',
            null,
            null,
            [
                'cantidad_registros' => $proveedores->count(),
                'archivo' => $nombreArchivo
            ]
        );

        return response()->streamDownload(function () use ($proveedores) {
            $salida = fopen('php://output', 'w');

            // BOM para compatibilidad con Excel y caracteres especiales.
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'ID',
                'Nombre',
                'Nombre del contacto',
                'Teléfono',
                'Correo electrónico',
                'Dirección',
                'Información general',
            ], ';');

            foreach ($proveedores as $proveedor) {
                fputcsv($salida, [
                    $proveedor->id_proveedor,
                    $proveedor->nombre,
                    $proveedor->nombre_contacto,
                    $proveedor->telefono,
                    $proveedor->email,
                    $proveedor->direccion,
                    $proveedor->informacion_general,
                ], ';');
            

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
        ]);


    }
}
