@extends('layouts.app')

@section('content')

<main class="flex-grow-1 p-4">

    <div class="mb-4">
        <h1 class="fw-bold mb-1">
            Bitácora de Actividades
        </h1>

        <p class="text-muted">
            Consulta las operaciones realizadas en el sistema.
        </p>
    </div>

    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">Registro de actividades</h5>
        </div>

        <div class="card-body">

            <!-- Filtros -->
            <form method="GET"
                  action="{{ route('bitacora.index') }}"
                  class="row g-3 mb-4">

                <div class="col-md-6">
                    <label for="accion" class="form-label">
                        Filtrar por acción
                    </label>

                    <select name="accion"
                            id="accion"
                            class="form-select">

                        <option value="">
                            Todas las acciones
                        </option>

                        @foreach($accionesPermitidas as $opcion)
                            <option value="{{ $opcion }}"
                                @selected($accion === $opcion)>
                                {{ $opcion }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="col-md-6 d-flex align-items-end gap-2">

                    <button type="submit" class="btn btn-primary">
                        Filtrar
                    </button>

                    <a href="{{ route('bitacora.index') }}"
                       class="btn btn-secondary">
                        Limpiar
                    </a>

                    <a href="{{ route('bitacora.exportarCsv', ['accion' => $accion]) }}"
                        class="btn btn-outline-success">
                            Exportar CSV
                    </a>

                </div>
            </form>

            <!-- Tabla de registros -->
            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Acción</th>
                            <th>Entidad</th>
                            <th>ID registro</th>
                            <th>Valores anteriores</th>
                            <th>Valores nuevos</th>
                            <th>IP</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($registros as $registro)

                            @php
                                $claseAccion = match(
                                    strtoupper($registro->accion)
                                ) {
                                    'CREATE', 'CREAR',
                                    'APROBAR', 'DEVOLVER'
                                        => 'bg-success',

                                    'UPDATE', 'EDITAR',
                                    'ACTUALIZAR_RETRASO'
                                        => 'bg-warning text-dark',

                                    'DELETE', 'ELIMINAR',
                                    'RECHAZAR'
                                        => 'bg-danger',

                                    'LOGIN', 'EXPORTAR_CSV'
                                        => 'bg-primary',

                                    default => 'bg-secondary'
                                };
                            @endphp

                            <tr>
                                <td>{{ $registro->id }}</td>

                                <td>
                                    {{ $registro->usuario->nom_usuario ?? 'Sistema / sin usuario' }}
                                </td>

                                <td>
                                    <span class="badge {{ $claseAccion }}">
                                        {{ $registro->accion }}
                                    </span>
                                </td>

                                <td>{{ $registro->entidad }}</td>

                                <td>
                                    {{ $registro->entidad_id ?? '—' }}
                                </td>

                                <!-- Valores anteriores -->
                                <td>
                                    <pre class="bg-light border rounded p-2 mb-0"
                                         style="max-width: 300px; max-height: 150px; overflow: auto;">{{ $registro->valores_antes !== null ? json_encode($registro->valores_antes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</pre>
                                </td>

                                <!-- Valores posteriores -->
                                <td>
                                    <pre class="bg-light border rounded p-2 mb-0"
                                         style="max-width: 300px; max-height: 150px; overflow: auto;">{{ $registro->valores_despues !== null ? json_encode($registro->valores_despues, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</pre>
                                </td>

                                <td>{{ $registro->ip ?? '—' }}</td>

                                <td>
                                    {{ $registro->creado_en?->format('d/m/Y H:i:s') }}
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    No se encontraron registros.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>

            </div>

            <!-- Paginación -->
            <div class="mt-3">
                {{ $registros->links() }}
            </div>

            <a href="{{ route('dashboard') }}"
               class="btn btn-secondary">
                Volver al Dashboard
            </a>

        </div>
    </div>

</main>

@endsection