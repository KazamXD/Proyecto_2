<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use Illuminate\Http\Request;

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
}