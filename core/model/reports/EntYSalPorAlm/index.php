<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../../../../db/connection.php';

// Agregar en cabezado de tipo de contenido para JSON
header('Content-Type: application/json; charset=utf-8');

try {
    // Crear la conexxion
    $conn = Database::connectSQLServer();

    // Opciones de Json
    $jsonOptions = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    function Entradas($conn, $FInicio, $FFinal, $Articulo, $Almacen, $Usuario){
        $Query = <<<SQL
        SELECT
            U.Nombre AS Usuario,
            I.Mov,
            I.MovId AS Folio,

            D.Articulo,
            AR.Descripcion1 AS Descripcion,
            CAST(ROUND(D.CantidadInventario,2) AS DECIMAL(18,2)) AS Piezas,
            CAST(ROUND(D.Cantidad,2) AS DECIMAL(18,2)) AS Kilos,

            I.FechaEmision,
            
            A1.Nombre AS AlmacenOrigen,
            A2.Nombre AS AlmacenDestino

        FROM [LAPILARICA].[dbo].[Inv] I
        LEFT JOIN [LAPILARICA].[dbo].[InvD] D
            ON I.ID = D.ID
        LEFT JOIN [LAPILARICA].[dbo].[Usuario] U
            ON I.Usuario = U.Usuario
        LEFT JOIN [LAPILARICA].[dbo].[Alm] A1
            ON I.Almacen = A1.Almacen
        LEFT JOIN [LAPILARICA].[dbo].[Alm] A2
            ON I.AlmacenDestino = A2.Almacen
        LEFT JOIN [LAPILARICA].[dbo].[Art] AR
            ON D.Articulo = AR.Articulo

        WHERE (
            (I.Mov IN ('IngresoProducto', 'Entrada Diversa') AND I.Almacen = :AlmacenO)
            OR
            (I.Mov = 'Transferencia' AND I.AlmacenDestino = :AlmacenD)
        )
        AND I.FechaEmision BETWEEN :FInicio AND :FFinal
        SQL;
        
        // Parámetros obligatorios
        $params = [
            ':AlmacenO' => $Almacen,
            ':AlmacenD' => $Almacen,
            ':FInicio' => $FInicio,
            ':FFinal'  => $FFinal
        ];

        // Parámetros opcionales
        if (!empty(trim($Articulo))) {
            $Query .= " AND D.Articulo LIKE :Articulo";
            $params[':Articulo'] = "%$Articulo%";
        }
        if (!empty(trim($Usuario))){
            $Query .= " AND I.Usuario = :Usuario";
            $params[':Usuario'] = $Usuario;
        }

        // Final de la consulta
        $Query .= " ORDER BY I.ID DESC";

        $stmt = $conn->prepare($Query);
        $stmt->execute($params);

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $data;
    }

    function Salidas($conn, $FInicio, $FFinal, $Articulo, $Almacen, $Usuario){
        $Query = <<<SQL
        SELECT
            U.Nombre AS Usuario,
            I.Mov,
            I.MovId AS Folio,

            D.Articulo,
            AR.Descripcion1 AS Descripcion,
            CAST(ROUND(D.CantidadInventario,2) AS DECIMAL(18,2)) AS Piezas,
            CAST(ROUND(D.Cantidad,2) AS DECIMAL(18,2)) AS Kilos,

            I.FechaEmision,
            
            A1.Nombre AS AlmacenOrigen,
            A2.Nombre AS AlmacenDestino

        FROM [LAPILARICA].[dbo].[Inv] I
        LEFT JOIN [LAPILARICA].[dbo].[InvD] D
            ON I.ID = D.ID
        LEFT JOIN [LAPILARICA].[dbo].[Usuario] U
            ON I.Usuario = U.Usuario
        LEFT JOIN [LAPILARICA].[dbo].[Alm] A1
            ON I.Almacen = A1.Almacen
        LEFT JOIN [LAPILARICA].[dbo].[Alm] A2
            ON I.AlmacenDestino = A2.Almacen
        LEFT JOIN [LAPILARICA].[dbo].[Art] AR
            ON D.Articulo = AR.Articulo

        WHERE A1.Almacen = :Almacen
        AND I.Mov IN ('Transferencia', 'Salida Diversa', 'AsgnarProducto')
        AND I.FechaEmision BETWEEN :FInicio AND :FFinal
        SQL;

        // Parámetros obligatorios
        $params = [
            ':Almacen' => $Almacen,
            ':FInicio' => $FInicio,
            ':FFinal'  => $FFinal
        ];

        // Parámetros opcionales
        if (!empty(trim($Articulo))) {
            $Query .= " AND D.Articulo LIKE :Articulo";
            $params[':Articulo'] = "%$Articulo%";
        }
        if (!empty(trim($Usuario))){
            $Query .= " AND I.Usuario = :Usuario";
            $params[':Usuario'] = $Usuario;
        }

        // Final de la consulta
        $Query .= " ORDER BY I.ID DESC";

        $stmt = $conn->prepare($Query);
        $stmt->execute($params);

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $data;
    }

    // Verificar qué función ejecutar en base a un parámetro
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        
        if ($action == 'getEntPorAlm' && isset($_GET['Inicio']) && isset($_GET['Final']) && isset($_GET['Almacen'])) {
            $data = Entradas($conn, $_GET['Inicio'], $_GET['Final'], trim($_GET['Articulo'] ?? ''), $_GET['Almacen'], trim($_GET['Usuario'] ?? ''));
        } elseif ($action == 'getSalPorAlm' && isset($_GET['Inicio']) && isset($_GET['Final']) && isset($_GET['Almacen'])) {
            $data = Salidas($conn, $_GET['Inicio'], $_GET['Final'], trim($_GET['Articulo'] ?? ''), $_GET['Almacen'], trim($_GET['Usuario'] ?? ''));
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