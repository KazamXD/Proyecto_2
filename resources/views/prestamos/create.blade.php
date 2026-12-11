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
                    <p class="text-muted">Seleccioná un código distinto por cada equipo físico.</p>
                    @if($equipos->isEmpty())
                        <div class="alert alert-warning">No hay equipos disponibles para préstamo.</div>
                    @endif

                    <div id="lista-equipos">

                        @php
                        $equiposAnteriores = old('equipos', []);
                        $equiposAnteriores = is_array($equiposAnteriores)
                            ? array_values(array_filter($equiposAnteriores, 'is_array'))
                            : [];
                        $equiposAnteriores = $equiposAnteriores ?: [['id_equipo' => '']];
                        @endphp

                        @foreach($equiposAnteriores as $indice => $anterior)
                        <div class="row g-2 mb-3 fila-equipo">
                            <div class="col-md-10">
                                <label class="form-label">Equipo</label>

                                <select
                                    name="equipos[{{ $indice }}][id_equipo]"
                                    class="form-select selector-equipo"
                                    required>
                                    <option value="">Seleccioná un equipo</option>

                                    @foreach($equipos as $equipo)
                                    <option
                                        value="{{ $equipo->id_equipo }}"
                                        {{ ($anterior['id_equipo'] ?? '') == $equipo->id_equipo ? 'selected' : '' }}>
                                        {{ $equipo->codigo }}
                                        - {{ $equipo->categoria->categoria_nombre ?? 'Sin categoría' }}
                                    </option>
                                    @endforeach
                                </select>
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

                    <button type="button" id="agregar-equipo" class="btn btn-outline-primary mb-4" @disabled($equipos->isEmpty())>
                        Agregar otro equipo
                    </button>


                    <div class="d-flex justify-content-between">
                        <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
                            Cancelar
                        </a>

                        <button type="submit" class="btn btn-primary" @disabled($equipos->isEmpty())>
                            Registrar préstamo
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

    <script>
        const listaEquipos = document.getElementById('lista-equipos');
        const agregarEquipo = document.getElementById('agregar-equipo');
        let siguienteIndice = listaEquipos.querySelectorAll('.fila-equipo').length;
        const totalEquipos = listaEquipos.querySelector('.selector-equipo').options.length - 1;

        function actualizarOpciones() {
            const selectores = [...listaEquipos.querySelectorAll('.selector-equipo')];
            const seleccionados = selectores.map(selector => selector.value).filter(Boolean);

            selectores.forEach(selector => {
                [...selector.options].forEach(opcion => {
                    opcion.disabled = opcion.value !== '' &&
                        opcion.value !== selector.value && seleccionados.includes(opcion.value);
                });
                const repetido = selector.value !== '' &&
                    seleccionados.filter(valor => valor === selector.value).length > 1;
                selector.setCustomValidity(repetido ? 'Seleccioná un equipo distinto.' : '');
            });

            agregarEquipo.disabled = selectores.length >= totalEquipos;
        }

        agregarEquipo.addEventListener('click', function() {
            const fila = listaEquipos.querySelector('.fila-equipo').cloneNode(true);
            const selector = fila.querySelector('.selector-equipo');
            selector.name = `equipos[${siguienteIndice++}][id_equipo]`;
            selector.value = '';
            selector.setCustomValidity('');
            listaEquipos.appendChild(fila);
            actualizarOpciones();
        });

        listaEquipos.addEventListener('click', function(evento) {
            if (evento.target.classList.contains('eliminar-equipo')) {
                if (listaEquipos.querySelectorAll('.fila-equipo').length > 1) {
                    evento.target.closest('.fila-equipo').remove();
                    actualizarOpciones();
                } else {
                    alert('El préstamo debe contener al menos un equipo.');
                }
            }
        });

        listaEquipos.addEventListener('change', actualizarOpciones);
        actualizarOpciones();
    </script>

</body>

</html>