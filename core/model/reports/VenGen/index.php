
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../db/connection.php';

// ======================================================
// 1. FUNCION DE CONSULTA
// ======================================================

function obtenerVentaGeneral($conexion, $inicio, $fin)
{
    $sql = "SELECT
                C.Ruta,
                C.Cliente,
                C.Nombre AS Nombre,
                SUM(VD.Cantidad * VD.Precio) AS Importe
            FROM Venta V
            INNER JOIN VentaD VD
                ON V.ID = VD.ID
            INNER JOIN Cte C
                ON V.Cliente = C.Cliente
            WHERE V.FechaEmision >= ?
                AND V.FechaEmision < DATEADD(DAY, 1, ?)
                AND V.Estatus = 'CONCLUIDO'
                AND V.Mov IN ('Factura', 'Remision NF')
            GROUP BY
                C.Ruta,
                C.Cliente,
                C.Nombre
            ORDER BY
                C.Ruta,
                Importe DESC";

    $consulta = $conexion->prepare($sql);

    $consulta->execute([$inicio, $fin]);

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

// ======================================================
// 2. VALIDAR METODO
// ======================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'error' => 'Método no permitido.'
    ]);

    exit;
}

// ======================================================
// 3. PROCESAR SOLICITUD
// ======================================================

try {

    $datos = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($datos)) {
        throw new Exception('Solicitud JSON inválida.');
    }

    $inicio = $datos['fechaInicio'] ?? '';
    $fin = $datos['fechaFin'] ?? '';

    if (!$inicio || !$fin) {
        throw new Exception('Debes seleccionar ambas fechas.');
    }

    $fechaInicio = DateTime::createFromFormat('!Y-m-d', $inicio);
    $fechaFin = DateTime::createFromFormat('!Y-m-d', $fin);

    if (
        !$fechaInicio ||
        $fechaInicio->format('Y-m-d') !== $inicio ||
        !$fechaFin ||
        $fechaFin->format('Y-m-d') !== $fin
    ) {
        throw new Exception('Formato de fecha inválido.');
    }

    if ($inicio > $fin) {
        throw new Exception('El periodo de fechas es incorrecto.');
    }

    // ==================================================
    // 4. CONECTAR A SQL SERVER
    // ==================================================

    $connectSQLServer = Database::connectSQLServer();

    if (!$connectSQLServer instanceof PDO) {
        throw new Exception('No se pudo establecer la conexión PDO.');
    }

    // ==================================================
    // 5. EJECUTAR CONSULTA
    // ==================================================

    $ventas = obtenerVentaGeneral(
        $connectSQLServer,
        $inicio,
        $fin
    );

    // ==================================================
    // 6. RESPUESTA
    // ==================================================

    echo json_encode([
        'success' => true,
        'total' => count($ventas),
        'data' => $ventas
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {

    http_response_code(500);

    error_log($e->getMessage());

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
?>

