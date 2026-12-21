<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../../../../db/connection.php';

// Agregar encabezado de tipo de contenido para JSON
header('Content-Type: application/json; charset=utf-8');

try {
    // Crear la conexion
    $conn = Database::connectSQLServer();

    // Opciones de json
    $jsonOptions = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    function Datos($conn, $date, $agente){
        $Query = <<<SQL
            select
                a.Agente,
                A.Nombre AS NOMBRE,
                VP.MovID AS PEDIDO,
                VD.Articulo AS CLAVE,
                Ar.Descripcion1 AS PRODUCTO,

                CAST(ROUND(SUM(CAST(VD.CantidadRegreso AS DECIMAL(18,4))), 2) AS DECIMAL(18,2)) AS TotalPZ,

                CAST(ROUND(SUM(VD.KilosRegreso), 2) AS DECIMAL(18,2)) AS TotalKG,

                VP.Camara,
                VP.Vehiculo

            from Venta VP

            left join Cte C
                ON VP.Cliente = C.Cliente

            LEFT JOIN CteEnviarA CE
                ON VP.Cliente = CE.Cliente
                AND VP.EnviarA = CE.ID

            LEFT JOIN VentaD VD
                ON VP.ID = VD.ID

            INNER JOIN Art Ar
                ON VD.Articulo = Ar.Articulo

            left join Agente A
                ON VP.Agente = A.Agente

            Where VP.Estatus IN ('Pendiente','Concluido')
                AND VP.FechaRequerida = :date
                AND VD.CantidadRegreso >= 1
                AND VP.Agente = :agente

            GROUP BY
                A.Agente,
                A.Nombre,
                VD.Articulo,
                Ar.Descripcion1,
                VP.Mov,
                VP.MovID,
                VP.Vehiculo,
                VP.Camara

            ORDER BY
                VP.MovID,
                A.Nombre,
                TotalPZ DESC,
                TotalKG DESC
        SQL; //:date

        $stmt = $conn->prepare($Query);
        $stmt->bindValue(':date', $date, PDO::PARAM_STR); // significa un parámetro
        $stmt->bindValue(':agente', $agente, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $data;
    }

    // Verificar qué función ejecutar en base a un parámetro
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        
        if ($action == 'getRegPorAgeAlDia' && isset($_GET['date']) && isset($_GET['agente'])) {
            $data = Datos($conn, $_GET['date'], $_GET['agente']);
        } elseif ($action == 'getAll') {
            $data = [];
        } else {
            $data = ["error" => "Acción no válida"];
        }

        // Comprobar si los datos están vacíos
        if (empty($data)) {
            // Si no hay datos, devolver un mensaje adecuado
            echo json_encode(["error" => "No hay datos disponibles."], $jsonOptions);
        } else {
            // Devolver los datos en formato JSON
            echo json_encode($data, $jsonOptions);
        }
    }

    $conn = null;

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "error" => "Error en SQL Server",
        "detalle" => $e->getMessage()
    ], $jsonOptions);

}
?>