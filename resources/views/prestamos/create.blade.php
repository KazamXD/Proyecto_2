<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar préstamo | SIGEL</title>

    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}">
</head>

<body class="bg-light">

    <div class="container py-4">

        <div class="mb-4">
            <h2>Registrar préstamo</h2>
            <p class="text-muted">Seleccioná el usuario y los equipos que se van a prestar.</p>
        </div>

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

                <form action="{{ route('prestamos.store') }}" method="POST">
                    @csrf

                    <div class="mb-4">
                        <label for="usuario_id" class="form-label">
                            Usuario que recibe el préstamo
                        </label>

                        <select name="usuario_id" id="usuario_id" class="form-select" required>
                            <option value="">Seleccioná un usuario</option>

                            @foreach($usuarios as $usuario)
                            <option
                                value="{{ $usuario->id }}"
                                {{ old('usuario_id') == $usuario->id ? 'selected' : '' }}>
                                {{ $usuario->nombre }} {{ $usuario->apellido }}
                                ({{ $usuario->nom_usuario }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <hr>

                    <h5 class="mb-3">Equipos del préstamo</h5>

                    <div id="lista-equipos">

                        @php
                        $equiposAnteriores = old('equipos', [
                        ['id_equipo' => '', 'cantidad' => 1]
                        ]);
                        @endphp

                        @foreach($equiposAnteriores as $indice => $anterior)
                        <div class="row g-2 mb-3 fila-equipo">
                            <div class="col-md-8">
                                <label class="form-label">Equipo</label>

                                <select
                                    name="equipos[{{ $indice }}][id_equipo]"
                                    class="form-select selector-equipo"
                                    required>
                                    <option value="">Seleccioná un equipo</option>

                                    @foreach($equipos as $equipo)
                                    <option
                                        value="{{ $equipo->id_equipo }}"
                                        data-disponibles="{{ $equipo->cantidad_disponible }}"
                                        {{ ($anterior['id_equipo'] ?? '') == $equipo->id_equipo ? 'selected' : '' }}>
                                        {{ $equipo->codigo }}
                                        - {{ $equipo->categoria->categoria_nombre ?? 'Sin categoría' }}
                                        ({{ $equipo->cantidad_disponible }} disponibles)
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Cantidad</label>

                                <input
                                    type="number"
                                    name="equipos[{{ $indice }}][cantidad]"
                                    class="form-control cantidad-equipo"
                                    min="1"
                                    value="{{ $anterior['cantidad'] ?? 1 }}"
                                    required>
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button
                                    type="button"
                                    class="btn btn-outline-danger w-100 eliminar-equipo">
                                    Quitar
                                </button>
                            </div>
                        </div>
                        @endforeach

                    </div>

                    <button type="button" id="agregar-equipo" class="btn btn-outline-primary mb-4">
                        Agregar otro equipo
                    </button>


                    <div class="d-flex justify-content-between">
                        <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
                            Cancelar
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Registrar préstamo
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

    <script>
        let siguienteIndice = {
            {
                count($equiposAnteriores)
            }
        };

        const listaEquipos = document.getElementById('lista-equipos');

        document.getElementById('agregar-equipo').addEventListener('click', function() {
            const fila = document.createElement('div');

            fila.className = 'row g-2 mb-3 fila-equipo';

            fila.innerHTML = `
            <div class="col-md-8">
                <label class="form-label">Equipo</label>

                <select
                    name="equipos[${siguienteIndice}][id_equipo]"
                    class="form-select selector-equipo"
                    required
                >
                    <option value="">Seleccioná un equipo</option>

                    @foreach($equipos as $equipo)
                        <option
                            value="{{ $equipo->id_equipo }}"
                            data-disponibles="{{ $equipo->cantidad_disponible }}"
                        >
                            {{ $equipo->codigo }}
                            - {{ $equipo->categoria->categoria_nombre ?? 'Sin categoría' }}
                            ({{ $equipo->cantidad_disponible }} disponibles)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Cantidad</label>

                <input
                    type="number"
                    name="equipos[${siguienteIndice}][cantidad]"
                    class="form-control cantidad-equipo"
                    min="1"
                    value="1"
                    required
                >
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button
                    type="button"
                    class="btn btn-outline-danger w-100 eliminar-equipo"
                >
                    Quitar
                </button>
            </div>
        `;

            listaEquipos.appendChild(fila);
            siguienteIndice++;
        });

        listaEquipos.addEventListener('click', function(evento) {
            if (evento.target.classList.contains('eliminar-equipo')) {
                const filas = listaEquipos.querySelectorAll('.fila-equipo');

                if (filas.length > 1) {
                    evento.target.closest('.fila-equipo').remove();
                } else {
                    alert('El préstamo debe contener al menos un equipo.');
                }
            }
        });

        listaEquipos.addEventListener('change', function(evento) {
            if (evento.target.classList.contains('selector-equipo')) {
                const fila = evento.target.closest('.fila-equipo');
                const cantidad = fila.querySelector('.cantidad-equipo');
                const disponibles = evento.target.selectedOptions[0].dataset.disponibles;

                if (disponibles) {
                    cantidad.max = disponibles;

                    if (parseInt(cantidad.value) > parseInt(disponibles)) {
                        cantidad.value = disponibles;
                    }
                } else {
                    cantidad.removeAttribute('max');
                }
            }
        });

        listaEquipos.addEventListener('input', function(evento) {
            if (evento.target.classList.contains('cantidad-equipo')) {
                const maximo = parseInt(evento.target.max);

                if (maximo && parseInt(evento.target.value) > maximo) {
                    evento.target.value = maximo;
                }
            }
        });
    </script>

</body>

</html>