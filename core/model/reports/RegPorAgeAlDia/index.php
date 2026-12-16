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
            SELECT *
            FROM Venta v
            WHERE v.Agente = :agente
            AND V.FechaEmision = :date
            AND v.Mov = 'Pedido'
            --AND v.Estatus ='PENDIENTE'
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