<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

require __DIR__ . '/../../../../db/connection.php';

// Agregar encabezado de tipo de contenido para JSON
header('Content-Type: application/json; charset=utf-8');

try {
    // Crear la conexion
    $conn = Database::connectSQLServer();

    // Opciones de json
    $jsonOptions = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    function Datos($conn, $dateI, $dateF, $agente){
        $Query = <<<SQL
            select 
            a.Agente ,
            A.Nombre as agente,
            VD.Articulo,
            Ar.Descripcion1,-- VP.Mov,VP.MovID, VP.Vehiculo ,VP.Camara ,
            SUM(CAST(VD.CantidadRegreso as DECIMAL)) AS TotalCantidad,
            SUM(ROUND(VD.KilosRegreso,3)) AS TotalKG
            --COUNT (V.ID) AS TotalVentas,SUM (CAST( V.PrecioTotal as INT)) as TotalVendido
            from Venta VP
            left join Cte C on VP.Cliente = C.Cliente
            LEFT JOIN CteEnviarA CE  ON VP.Cliente = CE.Cliente  AND VP.EnviarA = CE.ID
            LEFT JOIN VentaD VD on VP.ID = VD.ID
            INNER JOIN Art Ar ON VD.Articulo = Ar.Articulo
            left join Agente A on VP.Agente = A.Agente
            Where VP.Estatus in ('Pendiente','Concluido') --'Concluido' and V.Mov in ('Regreso Ruta','Devolucion NF')
            and VD.CantidadRegreso >=1
            AND VP.FechaRequerida BETWEEN :dateI AND :dateF
            AND VP.Agente NOT IN ('AG-0015' , 'AG-0012')
            GROUP BY
            A.Agente ,
                    A.Nombre,
                    VD.Articulo,
                    Ar.Descripcion1
                --  ,VP.Mov,VP.MovID, VP.Vehiculo ,VP.Camara       
            ORDER BY --V.Mov,
            A.Nombre , TotalCantidad desc,TotalKG desc
        SQL;

        $stmt = $conn->prepare($Query);
        $stmt->bindParam(':dateI', $dateI, PDO::PARAM_STR); // Significa un parametro
        $stmt->bindParam(':dateF', $dateF, PDO::PARAM_STR);
        $stmt->bindParam(':agente', $agente, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data;
    }

    //Verificar qué funcion ejecuta en base a un parametro
    if (isset($_GET['action'])) {
        $action = $_GET['action'];

        if ($action == 'getRegPorAgeALaSem' && isset($_GET['Inicio']) && isset($_GET['Final']) && isset($_GET['Agente'])) {
            $data = Datos($conn, $_GET['Inicio'], $_GET['Final'], $_GET['Agente']);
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

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Error en SQL Server",
        "detalle" => $e->getmessage()
    ], $jsonOptions);
}
?>