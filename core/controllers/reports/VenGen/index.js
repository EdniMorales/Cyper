
document.addEventListener("DOMContentLoaded", () => {

    const formulario = document.getElementById("formVentas");
    const tabla = document.getElementById("tablaVentas");
    const mensaje = document.getElementById("mensaje");

    const urlModelo =
        "/cypher/core/model/reports/VenGen/index.php";

    if (!formulario || !tabla || !mensaje) {
        console.error("No se encontraron los elementos HTML.");
        return;
    }

    formulario.addEventListener("submit", async (e) => {

        e.preventDefault();

        const fechaInicio =
            document.getElementById("fechaInicio").value;

        const fechaFin =
            document.getElementById("fechaFin").value;

        if (!fechaInicio || !fechaFin) {
            mensaje.textContent = "Selecciona ambas fechas.";
            return;
        }

        if (fechaInicio > fechaFin) {
            mensaje.textContent = "Periodo incorrecto.";
            return;
        }

        const boton = formulario.querySelector("button");

        boton.disabled = true;
        mensaje.textContent = "Consultando ventas...";
        tabla.innerHTML = "";

        try {

            const respuesta = await fetch(urlModelo, {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({
                    fechaInicio,
                    fechaFin
                })

            });

            const texto = await respuesta.text();

            let resultado;

            try {
                resultado = JSON.parse(texto);
            } catch (error) {
                console.error("Error al convertir la respuesta a JSON:", error);
                throw new Error(
                    "PHP devolvió una respuesta que no es JSON. Revisa el contenido recibido en Console."
                );
            }

            if (!respuesta.ok || !resultado.success) {
                throw new Error(
                    resultado.error || "Error al consultar ventas."
                );
            }

            if (resultado.data.length === 0) {

                tabla.innerHTML = `
                    <tr>
                        <td colspan="4">
                            No se encontraron ventas.
                        </td>
                    </tr>
                `;

                mensaje.textContent = "Consulta finalizada.";

                return;
            }

            resultado.data.forEach(venta => {

                const fila = document.createElement("tr");

                const columnas = [
                    venta.Ruta,
                    venta.Cliente,
                    venta.Nombre,
                    Number(venta.Importe || 0).toLocaleString(
                        "es-MX",
                        {
                            style: "currency",
                            currency: "MXN"
                        }
                    )
                ];

                columnas.forEach(valor => {
                    const celda = document.createElement("td");
                    celda.textContent = valor ?? "";
                    fila.appendChild(celda);

                });

                tabla.appendChild(fila);

            });

            mensaje.textContent =
                `Registros encontrados: ${resultado.total}`;

        } catch (error) {

            console.error("Error en Venta General:", error);

            mensaje.textContent = error.message;

        } finally {

            boton.disabled = false;
            boton.textContent = "Consultar";

        }

    });

});
