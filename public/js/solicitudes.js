document.addEventListener('DOMContentLoaded', function () {

    const equipos = document.getElementById('equipos');
    const fechaInicio = document.getElementById('fecha_inicio');
    const fechaFin = document.getElementById('fecha_fin');

    // Comprobar que existe el formulario
    if (!equipos || !fechaInicio || !fechaFin) {
        return;
    }

    function actualizarFechas() {

        const seleccionados = Array.from(
            equipos.selectedOptions
        );

        // Comprobar equipos y fecha inicial
        if (
            seleccionados.length === 0 ||
            !fechaInicio.value
        ) {
            fechaFin.disabled = true;
            fechaFin.value = '';
            fechaFin.removeAttribute('min');
            fechaFin.removeAttribute('max');

            return;
        }

        // Obtener el límite más restrictivo
        const diasMaximos = Math.min(
            ...seleccionados.map(
                equipo => Number(equipo.dataset.dias)
            )
        );

        // Convertir fecha inicial
        const inicio = new Date(fechaInicio.value);

        // Calcular fecha máxima
        const fechaMaxima = new Date(inicio);

        fechaMaxima.setDate(
            fechaMaxima.getDate() + diasMaximos
        );

        // Calcular fecha mínima
        const fechaMinima = new Date(inicio);

        fechaMinima.setMinutes(
            fechaMinima.getMinutes() + 1
        );

        // Habilitar fecha de devolución
        fechaFin.disabled = false;

        fechaFin.min = formatearFecha(fechaMinima);
        fechaFin.max = formatearFecha(fechaMaxima);

        // Limpiar fecha fuera del rango
        if (
            fechaFin.value &&
            (
                fechaFin.value < fechaFin.min ||
                fechaFin.value > fechaFin.max
            )
        ) {
            fechaFin.value = '';
        }
    }

    function formatearFecha(fecha) {

        const anio = fecha.getFullYear();

        const mes = String(
            fecha.getMonth() + 1
        ).padStart(2, '0');

        const dia = String(
            fecha.getDate()
        ).padStart(2, '0');

        const hora = String(
            fecha.getHours()
        ).padStart(2, '0');

        const minuto = String(
            fecha.getMinutes()
        ).padStart(2, '0');

        return `${anio}-${mes}-${dia}T${hora}:${minuto}`;
    }

    equipos.addEventListener('change', actualizarFechas);

    fechaInicio.addEventListener('change', actualizarFechas);

    actualizarFechas();

});