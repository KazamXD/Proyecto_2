<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use Illuminate\Http\Request;
use App\Services\ServicioBitacora;

class BitacoraController extends Controller
{
    public function index(Request $request)
    {
        // Obtener las acciones existentes en la bitácora
        $accionesPermitidas = Bitacora::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion')
            ->all();

        // Obtener filtro
        $accion = $request->query('accion', '');

        if (
            !is_string($accion) ||
            !in_array($accion, $accionesPermitidas, true)
        ) {
            $accion = '';
        }

        // Consultar bitácora
        $registros = Bitacora::with('usuario')
            ->when($accion !== '', function ($query) use ($accion) {
                $query->where('accion', $accion);
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('bitacora.index', compact(
            'registros',
            'accion',
            'accionesPermitidas'
        ));

    }

    public function exportarCsv(Request $request)
        {
            // Obtener las acciones existentes
            $accionesPermitidas = Bitacora::query()
                ->distinct()
                ->pluck('accion')
                ->all();

            // Validar filtro
            $accion = $request->query('accion', '');

            if (
                !is_string($accion) ||
                !in_array($accion, $accionesPermitidas, true)
            ) {
                $accion = '';
            }

            // Consultar registros respetando el filtro
            $registros = Bitacora::with('usuario')
                ->when($accion !== '', function ($query) use ($accion) {
                    $query->where('accion', $accion);
                })
                ->orderByDesc('id')
                ->get();

            $nombreArchivo = 'bitacora_'
                . now()->format('Ymd_His') . '.csv';

            // Registrar la exportación
            ServicioBitacora::registrar(
                auth()->id(),
                'EXPORTAR_CSV',
                'bitacora',
                null,
                null,
                [
                    'cantidad_registros' => $registros->count(),
                    'archivo' => $nombreArchivo,
                    'filtro_accion' => $accion ?: 'Todas'
                ]
            );

            return response()->streamDownload(function () use ($registros) {

                $salida = fopen('php://output', 'w');

                fwrite($salida, "\xEF\xBB\xBF");

                fputcsv($salida, [
                    'ID',
                    'Usuario',
                    'Acción',
                    'Entidad',
                    'ID de entidad',
                    'Valores anteriores',
                    'Valores posteriores',
                    'IP',
                    'Fecha'
                ], ';', '"', '');

                foreach ($registros as $registro) {

                    $fila = [
                        $registro->id,
                        $registro->usuario->nom_usuario ?? 'Sistema / sin usuario',
                        $registro->accion,
                        $registro->entidad,
                        $registro->entidad_id ?? '',
                        $registro->valores_antes !== null
                            ? json_encode($registro->valores_antes, JSON_UNESCAPED_UNICODE)
                            : '',
                        $registro->valores_despues !== null
                            ? json_encode($registro->valores_despues, JSON_UNESCAPED_UNICODE)
                            : '',
                        $registro->ip ?? '',
                        $registro->creado_en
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