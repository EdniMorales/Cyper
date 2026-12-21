
document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // ELEMENTOS DEL DOM
    // ==========================================

    const form = document.getElementById('formReporte');
    const btnConsultar = document.getElementById('btnConsultar');
    const btnLimpiar = document.getElementById('btnLimpiar');

    const estadoConsulta = document.getElementById('estadoConsulta');
    const totalRegistros = document.getElementById('totalRegistros');
    const tablaResultados = document.getElementById('tablaResultados');

    const fechaInicio = document.getElementById('fechaInicio');
    const fechaFinal = document.getElementById('fechaFinal');

    // ==========================================
    // CONFIGURACIÓN
    // ==========================================

    // Ruta del modelo PHP
    const API_URL = '/cypher/core/model/reports/EntYSalPorAlm/index.php';

    // Columnas que se mostrarán en la tabla
    const columnas = {
        Usuario: 'Usuario',
        Mov: 'Movimiento',
        Folio: 'Folio',
        Articulo: 'Artículo',
        Descripcion: 'Descripción',
        Piezas: 'Piezas',
        Kilos: 'Kilos',
        FechaEmision: 'Fecha de emisión',
        AlmacenOrigen: 'Almacén origen',
        AlmacenDestino: 'Almacén destino'
    };

    // ==========================================
    // MENSAJES DE ESTADO
    // ==========================================

    function mostrarEstado(mensaje, tipo = 'info') {

        estadoConsulta.textContent = mensaje;

        estadoConsulta.className = `estado-${tipo}`;
    }

    function limpiarEstado() {

        estadoConsulta.textContent = '';
        estadoConsulta.className = '';
    }

    // ==========================================
    // TABLA DE RESULTADOS
    // ==========================================

    function limpiarTabla(mensaje = 'Realiza una consulta para visualizar los movimientos.') {

        tablaResultados.innerHTML = '';

        const thead = document.createElement('thead');
        const tbody = document.createElement('tbody');

        const trHead = document.createElement('tr');
        const th = document.createElement('th');

        th.textContent = 'Resultados';

        trHead.appendChild(th);
        thead.appendChild(trHead);

        const trBody = document.createElement('tr');
        const td = document.createElement('td');

        td.textContent = mensaje;

        trBody.appendChild(td);
        tbody.appendChild(trBody);

        tablaResultados.append(thead, tbody);

        totalRegistros.textContent = '0 registros';
    }

    function generarTabla(data) {

        tablaResultados.innerHTML = '';

        const thead = document.createElement('thead');
        const tbody = document.createElement('tbody');

        // Obtener las columnas disponibles
        const campos = Object.keys(data[0]);

        // Crear encabezados
        const trHead = document.createElement('tr');

        campos.forEach(campo => {

            const th = document.createElement('th');

            th.textContent = columnas[campo] || campo;

            trHead.appendChild(th);

        });

        thead.appendChild(trHead);

        // Crear filas
        data.forEach(registro => {

            const tr = document.createElement('tr');

            campos.forEach(campo => {

                const td = document.createElement('td');

                const valor = registro[campo];

                td.textContent =
                    valor === null || valor === undefined
                        ? ''
                        : valor;

                tr.appendChild(td);

            });

            tbody.appendChild(tr);

        });

        tablaResultados.append(thead, tbody);

        // Actualizar contador
        totalRegistros.textContent =
            `${data.length} ${data.length === 1 ? 'registro' : 'registros'}`;

    }

    // ==========================================
    // VALIDAR FORMULARIO
    // ==========================================

    function validarFormulario() {

        if (!fechaInicio.value || !fechaFinal.value) {

            mostrarEstado('Debes seleccionar ambas fechas.', 'error');

            return false;
        }

        if (fechaInicio.value > fechaFinal.value) {

            mostrarEstado(
                'La fecha inicial no puede ser mayor que la fecha final.',
                'error'
            );

            return false;
        }

        return true;
    }

    // ==========================================
    // CONSULTAR INFORMACIÓN
    // ==========================================

    async function consultarReporte(event) {

        event.preventDefault();

        limpiarEstado();

        if (!validarFormulario()) {
            return;
        }

        // Obtener datos del formulario
        const formData = new FormData(form);

        const params = new URLSearchParams();

        // Parámetros obligatorios
        params.append('action', formData.get('action'));
        params.append('Inicio', formData.get('Inicio'));
        params.append('Final', formData.get('Final'));
        params.append('Almacen', formData.get('Almacen'));

        // Parámetros opcionales
        const articulo = formData.get('Articulo').trim();
        const usuario = formData.get('Usuario').trim();

        if (articulo !== '') {
            params.append('Articulo', articulo);
        }

        if (usuario !== '') {
            params.append('Usuario', usuario);
        }

        // Estado de carga
        btnConsultar.disabled = true;
        btnConsultar.textContent = 'Consultando...';

        limpiarTabla('Consultando información...');

        mostrarEstado('Obteniendo movimientos de inventario...', 'info');

        try {

            const response = await fetch(
                `${API_URL}?${params.toString()}`,
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            // Comprobar respuesta HTTP
            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }

            const data = await response.json();

            // Comprobar errores del servidor
            if (!Array.isArray(data)) {

                throw new Error(
                    data.error || 'La respuesta del servidor no es válida.'
                );

            }

            // Comprobar resultados vacíos
            if (data.length === 0) {

                limpiarTabla('No se encontraron movimientos.');

                mostrarEstado(
                    'No se encontraron registros con los filtros seleccionados.',
                    'warning'
                );

                return;
            }

            // Generar tabla
            generarTabla(data);

            mostrarEstado(
                `Consulta completada. Se encontraron ${data.length} registros.`,
                'success'
            );

        } catch (error) {

            console.error('Error al consultar el reporte:', error);

            limpiarTabla('No fue posible obtener los resultados.');

            mostrarEstado(
                error.message || 'Ocurrió un error al consultar el reporte.',
                'error'
            );

        } finally {

            // Restaurar botón
            btnConsultar.disabled = false;
            btnConsultar.textContent = 'Consultar';

        }

    }

    // ==========================================
    // LIMPIAR FORMULARIO
    // ==========================================

    function limpiarFormulario() {

        limpiarEstado();

        limpiarTabla();

        btnConsultar.disabled = false;
        btnConsultar.textContent = 'Consultar';

    }

    // ==========================================
    // EVENTOS
    // ==========================================

    form.addEventListener('submit', consultarReporte);

    btnLimpiar.addEventListener('click', () => {

        // El botón reset limpia automáticamente los campos
        limpiarFormulario();

    });

    // ==========================================
    // INICIALIZACIÓN
    // ==========================================

    limpiarTabla();

});
