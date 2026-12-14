
@extends('layouts.app')

@section('content')

<main class="flex-grow-1 p-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h1 class="fw-bold mb-1">
                Solicitudes de Equipos
            </h1>

            <p class="text-muted mb-0">
                Consulta y gestión de solicitudes de préstamo.
            </p>
        </div>

        @if($puedeCrear)

            <a href="{{ route('solicitudes.create') }}"
               class="btn btn-success">

                + Nueva solicitud

            </a>

        @endif

    </div>

    <!-- Mensajes de éxito -->
    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    <!-- Mensajes de error -->
    @if($errors->any())

        <div class="alert alert-danger">
            <ul class="mb-0">

                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach

            </ul>
        </div>

    @endif

    <!-- Tarjeta principal -->
    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">
                Solicitudes registradas
            </h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Equipo</th>
                            <th>Fecha de inicio</th>
                            <th>Fecha de devolución</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($solicitudes as $solicitud)

                            <tr>

                                <!-- ID -->
                                <td>
                                    {{ $solicitud->id_solicitud }}
                                </td>

                                <!-- Usuario -->
                                <td>
                                    {{ $solicitud->usuario->nom_usuario }}
                                </td>

                                <!-- Equipo -->
                                <td>
                                    @forelse($solicitud->equipos as $equipo)
                                        <div class="mb-1">
                                            <strong>{{ $equipo->codigo }}</strong>
                                            <br>
                                            <small class="text-muted">
                                                {{ $equipo->categoria->categoria_nombre ?? 'Sin categoría' }}
                                            </small>
                                        </div>
                                    @empty
                                        <span class="text-muted">Sin equipos</span>
                                    @endforelse
                                </td>

                                <!-- Fecha de inicio -->
                                <td>
                                    {{ $solicitud->fecha_inicio }}
                                </td>

                                <!-- Fecha de devolución -->
                                <td>
                                    {{ $solicitud->fecha_fin }}
                                </td>

                                <!-- Estado -->
                                <td>

                                    @php
                                        $claseEstado = match($solicitud->estado) {
                                            'pendiente' => 'bg-warning text-dark',
                                            'aprobada' => 'bg-success',
                                            'rechazada' => 'bg-danger',
                                            'cancelada' => 'bg-secondary',
                                            default => 'bg-secondary'
                                        };
                                    @endphp

                                    <span class="badge {{ $claseEstado }}">
                                        {{ ucfirst($solicitud->estado) }}
                                    </span>

                                </td>

                                <!-- Acciones -->
                                <td>

                                    @if($solicitud->estado === 'pendiente')

                                        <!-- Aprobar -->
                                        @if($puedeAprobar && Route::has('solicitudes.aprobar'))

                                            <form
                                                action="{{ route('solicitudes.aprobar') }}"
                                                method="POST"
                                                class="d-inline"
                                            >

                                                @csrf
                                                @method('PATCH')

                                                <input
                                                    type="hidden"
                                                    name="solicitud_id"
                                                    value="{{ $solicitud->id_solicitud }}"
                                                >

                                                <button type="submit"
                                                        class="btn btn-success btn-sm">
                                                    Aprobar
                                                </button>

                                            </form>

                                        @endif

                                        <!-- Rechazar -->
                                        @if($puedeRechazar && Route::has('solicitudes.rechazar'))

                                            <form
                                                action="{{ route('solicitudes.rechazar') }}"
                                                method="POST"
                                                class="d-inline"
                                            >

                                                @csrf
                                                @method('PATCH')

                                                <input
                                                    type="hidden"
                                                    name="solicitud_id"
                                                    value="{{ $solicitud->id_solicitud }}"
                                                >

                                                <input
                                                    type="text"
                                                    name="motivo_rechazo"
                                                    class="form-control form-control-sm d-inline-block"
                                                    style="width: 180px;"
                                                    maxlength="255"
                                                    placeholder="Motivo del rechazo"
                                                    aria-label="Motivo del rechazo"
                                                    required
                                                >

                                                <button type="submit"
                                                        class="btn btn-danger btn-sm">
                                                    Rechazar
                                                </button>

                                            </form>

                                        @endif

                                        <!-- Cancelar -->
                                        @if(
                                            $puedeCancelar &&
                                            $solicitud->estado === 'pendiente' &&
                                            (int) $solicitud->usuario_id === (int) $usuarioId
                                        )

                                            <form
                                                action="{{ route('solicitudes.cancelar') }}"
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('¿Seguro que deseas cancelar esta solicitud?');"
                                            >

                                                @csrf
                                                @method('PATCH')

                                                <input
                                                    type="hidden"
                                                    name="solicitud_id"
                                                    value="{{ $solicitud->id_solicitud }}"
                                                >

                                                <button type="submit"
                                                        class="btn btn-warning btn-sm">
                                                    Cancelar
                                                </button>

                                            </form>

                                        @endif

                                    @else

                                        <span class="text-muted">
                                            Sin acciones
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    No hay solicitudes registradas.
                                </td>
                            </tr>

                        @endforelse

                        

                    </tbody>

                </table>

                @if(Auth::user()->tienePermiso('reportes.ver'))
                    <a href="{{ route('solicitudes.exportarCsv') }}"
                    class="btn btn-outline-success">
                        Exportar CSV
                    </a>
                @endif

                <!-- Botón Volver -->
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                    Volver al Dashboard
                </a>

            </div>

        </div>

    </div>

</main>

@endsection
