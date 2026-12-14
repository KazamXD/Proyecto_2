<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de préstamos | SIGEL</title>

    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}">
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Gestión de préstamos</h2>
            <p class="text-muted mb-0">Consulta y control de préstamos de equipos.</p>
        </div>

        <a href="{{ route('prestamos.exportarCsv') }}"
        class="btn btn-outline-success">
            Exportar CSV
        </a>

        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                Volver al inicio
            </a>

            @if($puedeCrear)
                <a href="{{ route('prestamos.create') }}"
                   class="btn btn-primary">
                    Registrar préstamo
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>N.º</th>
                            <th>Usuario</th>
                            <th>Operador</th>
                            <th>Fecha de entrega</th>
                            <th>Fecha límite</th>
                            <th>Equipos del préstamo</th>
                            <th>Estado del préstamo</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($prestamos as $prestamo)
                            @php
                                $estado = $prestamo->estado;
                            @endphp

                            <tr>
                                <td>{{ $prestamo->id_prestamo }}</td>

                                <td>
                                    {{ $prestamo->usuario
                                        ? $prestamo->usuario->nombre . ' ' . $prestamo->usuario->apellido
                                        : 'Usuario no disponible' }}
                                </td>

                                <td>
                                    {{ $prestamo->operador
                                        ? $prestamo->operador->nombre . ' ' . $prestamo->operador->apellido
                                        : 'Operador no disponible' }}
                                </td>

                                <td>
                                    {{ $prestamo->fecha_entrega
                                        ? $prestamo->fecha_entrega->format('d/m/Y H:i')
                                        : '—' }}
                                </td>

                                <td>
                                    {{ $prestamo->fecha_limite
                                        ? $prestamo->fecha_limite->format('d/m/Y H:i')
                                        : '—' }}
                                </td>

                                <td>
                                    @forelse($prestamo->detalles as $detalle)

                                        @if($detalle->equipo)

                                            @php
                                                $claseEquipo = match($detalle->equipo->nombre_estado) {
                                                    'Disponible' => 'bg-success',
                                                    'Prestado' => 'bg-warning text-dark',
                                                    'Mantenimiento' => 'bg-danger',
                                                    default => 'bg-secondary'
                                                };
                                            @endphp

                                            <div class="mb-1">

                                                <strong>
                                                    {{ $detalle->equipo->codigo }}
                                                </strong>

                                                <span class="badge {{ $claseEquipo }}" title="Estado actual del equipo">
                                                    {{ $detalle->equipo->nombre_estado }}
                                                </span>

                                            </div>

                                        @else

                                            <div class="text-muted">
                                                Equipo no disponible
                                            </div>

                                        @endif

                                    @empty

                                        <span class="text-muted">Sin equipos</span>

                                    @endforelse
                                </td>

                                <td>
                                    @if($estado === 'devuelto')
                                        <span class="badge bg-success">Devuelto</span>
                                    @elseif($estado === 'retrasado')
                                        <span class="badge bg-danger">Retrasado</span>
                                    @elseif($estado === 'prestado')
                                        <span class="badge bg-warning text-dark">Prestado</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $estado }}</span>
                                    @endif
                                </td>

                                <td>
                                    @if(
                                        $puedeDevolver &&
                                        in_array($prestamo->estado, ['prestado', 'retrasado'], true) &&
                                        !$prestamo->fecha_devolucion
                                    )
                                        <form
                                            action="{{ route('prestamos.devolver', $prestamo->id_prestamo) }}"
                                            method="POST"
                                            onsubmit="return confirm('¿Confirmás la devolución de este préstamo?');"
                                        >
                                            @csrf
                                            @method('PUT')

                                            <button type="submit" class="btn btn-success btn-sm">
                                                Registrar devolución
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted">Sin acciones</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    No hay préstamos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $prestamos->links() }}
            </div>

        </div>
    </div>

</div>

</body>
</html>
