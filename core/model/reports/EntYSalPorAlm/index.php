<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../../../../db/connection.php';

// Agregar en cabezado de tipo de contenido para JSON
header('Conntent-Type: application/json; charset=utf-8');

try {
    // Crear la conexxion
    $conn = Database::connectSQLServer();

    // Opciones de Json
    $jsonOptions = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    function Entradas($conn, $FInicio, $FFinal, $Almacen){
        $Query = <<<SQL

        SQL;

        $stmt = $conn->prepare($Query);
        //$stmt->bindValue(':date', $date, PDO::PARAM_STR); // significa un parámetro
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $data;
    }

    function Salidas($conn, $FInicio, $FFinal, $Almacen){
        $Query = <<<SQL

        SQL;
        
        $stmt = $conn->prepare($Query);
        //$stmt->bindValue(':date', $date, PDO::PARAM_STR); // significa un parámetro
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $data;
    }

    // Verificar qué función ejecutar en base a un parámetro
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        
        if ($action == 'getEntPorAlm' && isset($_GET['date']) && isset($_GET['agente'])) {
            $data = Entradas($conn, $_GET['inicio'], $_GET['fin'], $_GET['almacen']);
        } elseif ($action == 'getSalPorAlm') {
            $data = Salidas($conn, $_GET['inicio'], $_GET['fin'], $_GET['almacen']);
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
        "detalle" => $e->getMessage()
    ], $jsonOptions);
}

?>