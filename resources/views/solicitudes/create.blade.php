@extends('layouts.app')

@section('content')

<main class="flex-grow-1 p-4">

    <!-- Encabezado -->
    <div class="mb-4">
        <h1 class="fw-bold mb-1">
            Solicitud de Equipos
        </h1>

        <p class="text-muted">
            Selecciona los equipos y el período en que deseas utilizarlos.
        </p>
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

    <!-- Comprobar préstamos retrasados -->
    @if($tieneRetrasos)
        <div class="alert alert-danger shadow-sm">
            <h5 class="alert-heading">
                No puedes realizar nuevas solicitudes
            </h5>
            <p>
                Actualmente tienes préstamos retrasados
                pendientes de devolución.
            </p>
            <hr>
            <p class="mb-0">
                Debes devolver los equipos pendientes
                antes de solicitar otros.
            </p>

        </div>

    @else

        <!-- Tarjeta del formulario -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    Información de la solicitud
                </h5>
            </div>

            <div class="card-body">
                <form action="{{ route('solicitudes.store') }}"
                      method="POST">

                    @csrf
                    <div class="row g-3">

                        <!-- Equipos -->
                        <div class="col-12">

                            <label for="equipos" class="form-label">
                                Equipos solicitados
                            </label>

                            <select
                                name="equipos[]"
                                id="equipos"
                                class="form-select"
                                multiple
                                size="6"
                                required
                            >

                                @foreach($equipos as $equipo)

                                    <option
                                        value="{{ $equipo->id_equipo }}"
                                        data-dias="{{ $equipo->dias_max_prestamo }}"
                                        @selected(in_array(
                                            $equipo->id_equipo,
                                            (array) old('equipos', [])
                                        ))
                                    >
                                        {{ $equipo->codigo }} -
                                        {{ $equipo->categoria_nombre }}
                                        (Máximo {{ $equipo->dias_max_prestamo }} días)
                                    </option>

                                @endforeach

                            </select>

                            <div class="form-text">
                                Mantén presionada la tecla Ctrl
                                para seleccionar varios equipos.
                            </div>
                        </div>

                        <!-- Fecha de inicio -->
                        <div class="col-md-6">

                            <label for="fecha_inicio" class="form-label">
                                Fecha y hora de inicio
                            </label>

                            <input
                                type="datetime-local"
                                name="fecha_inicio"
                                id="fecha_inicio"
                                class="form-control"
                                min="{{ now()->format('Y-m-d\TH:i') }}"
                                value="{{ old('fecha_inicio') }}"
                                required
                            >

                        </div>

                        <!-- Fecha de devolución -->
                        <div class="col-md-6">

                            <label for="fecha_fin" class="form-label">
                                Fecha y hora de devolución
                            </label>

                            <input
                                type="datetime-local"
                                name="fecha_fin"
                                id="fecha_fin"
                                class="form-control"
                                value="{{ old('fecha_fin') }}"
                                required
                                disabled
                            >

                            <div class="form-text">
                                El límite se calculará automáticamente
                                según los equipos seleccionados.
                            </div>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="d-flex gap-2 mt-4">

                        <button type="submit" class="btn btn-success">
                            Enviar solicitud
                        </button>

                        <a href="{{ route('solicitudes.index') }}"
                            class="btn btn-secondary">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    @endif
</main>

@endsection

@push('scripts')
    <script src="{{ asset('js/solicitudes.js') }}"></script>
@endpush
