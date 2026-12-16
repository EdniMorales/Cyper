// =====================================================
// EVENTOS DE LA VENTANA
// =====================================================

window.addEventListener('DOMContentLoaded', (event) => {
    // Elementos del DOM
    const form = document.getElementById('formReporte');
    const fechaInput = document.getElementById('fecha');
    const agenteInput = document.getElementById('agente');

    const btnConsultar = document.getElementById('btnConsultar');
    const btnLimpiar = document.getElementById('btnLimpiar');

    const tabla = document.getElementById('tablaResultados');
    const totalRegistros = document.getElementById('totalRegistros');
    const estadoConsulta = document.getElementById('estadoConsulta');

    // Endpoint PHP
    const API_URL = './core/model/reports/RegPorAgeAlDia/index.php';

    // Consultar reporte
    form.addEventListener('submit', async (event) => {

        event.preventDefault();

        const fecha = fechaInput.value;
        const agente = agenteInput.value.trim();

        if (!fecha || !agente) {
            mostrarEstado('Ingresa la fecha y el agente.', 'error');
            return;
        }

        await consultarReporte(fecha, agente);

});

// =====================================================
// FUNCIONES
// =====================================================

async function consultarReporte(fecha, agente) {

        try {

            btnConsultar.disabled = true;
            btnConsultar.textContent = 'Consultando...';

            mostrarEstado('Consultando información...', 'info');

            limpiarTabla();

            const parametros = new URLSearchParams({
                action: 'getRegPorAgeAlDia',
                date: fecha,
                agente: agente
            });

            const respuesta = await fetch(`${API_URL}?${parametros.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                throw new Error(
                    resultado.detalle ||
                    resultado.error ||
                    'Error al consultar el servidor.'
                );
            }

            // El backend puede devolver un arreglo directamente
            // o un objeto que contenga la propiedad data.
            const registros = Array.isArray(resultado)
                ? resultado
                : resultado.data;

            if (resultado.error) {
                throw new Error(resultado.error);
            }

            if (!Array.isArray(registros) || registros.length === 0) {

                totalRegistros.textContent = '0 registros';

                mostrarEstado(
                    'No se encontraron registros para los filtros seleccionados.',
                    'warning'
                );

                return;
            }

            // Construir tabla
            generarTabla(registros);

            totalRegistros.textContent =
                `${registros.length} registros`;

            mostrarEstado(
                'Consulta realizada correctamente.',
                'success'
            );

        } catch (error) {

            console.error('Error en la consulta:', error);

            mostrarEstado(
                error.message || 'Ocurrió un error al consultar.',
                'error'
            );

        } finally {

            btnConsultar.disabled = false;
            btnConsultar.textContent = 'Consultar';

        }

    }

    // Generar tabla dinámica
    function generarTabla(registros) {

        const thead = tabla.createTHead();
        const tbody = tabla.createTBody();

        // Obtener nombres de columnas del primer registro
        const columnas = Object.keys(registros[0]);

        // Crear encabezados
        const filaEncabezado = thead.insertRow();

        columnas.forEach(columna => {

            const th = document.createElement('th');

            th.textContent = columna;

            filaEncabezado.appendChild(th);

        });

        // Crear filas
        registros.forEach(registro => {

            const fila = tbody.insertRow();

            columnas.forEach(columna => {

                const celda = fila.insertCell();

                const valor = registro[columna];

                celda.textContent =
                    valor === null || valor === undefined
                        ? ''
                        : String(valor);

            });

        });

    }

    // Limpiar tabla
    function limpiarTabla() {

        tabla.replaceChildren();

        const thead = tabla.createTHead();
        const tbody = tabla.createTBody();

        const encabezado = thead.insertRow();
        const th = document.createElement('th');

        th.textContent = 'Resultados';

        encabezado.appendChild(th);

        const fila = tbody.insertRow();
        const celda = fila.insertCell();

        celda.textContent = 'Sin información disponible.';

        totalRegistros.textContent = '0 registros';

    }

    // Mostrar mensajes
    function mostrarEstado(mensaje, tipo) {

        estadoConsulta.textContent = mensaje;

        estadoConsulta.className = `estado ${tipo}`;

    }

    // Limpiar formulario y resultados
    btnLimpiar.addEventListener('click', () => {

        limpiarTabla();

        estadoConsulta.textContent = '';
        estadoConsulta.className = '';

    });

    // Inicializar tabla
    limpiarTabla();

});