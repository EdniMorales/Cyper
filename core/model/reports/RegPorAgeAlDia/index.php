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

    function Datos($conn, $date){
        $Query = <<<SQL
            SELECT *
            FROM Venta v
            WHERE v.Agente = 'AG-0017'
            AND V.FechaEmision = :date
            AND v.Mov = 'Pedido'
            --AND v.Estatus ='PENDIENTE'
        SQL; //:date

        $stmt = $conn->prepare($Query);
        $stmt->bindValue(':date', $date, PDO::PARAM_STR); //bind_param("i", $date);  // "i" significa un parámetro entero
        $stmt->execute();
        //$result = $stmt->get_result();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        /* $data = array();
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }*/
        //echo json_encode(["mensaje" => "PHP está ejecutando correctamente"]);
        
        return $data;
    }

    // Verificar qué función ejecutar en base a un parámetro
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        
        if ($action == 'getRegPorAgeAlDia' && isset($_GET['date'])) {
            $data = Datos($conn, $_GET['date']);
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