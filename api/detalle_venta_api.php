<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';
$filtro = $_POST['filtro'] ?? 'todos';

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

date_default_timezone_set('America/Guayaquil');

$where = " WHERE negocio = '$nombre_bd' ";

$sql = "SELECT * FROM ventas $where ORDER BY fecha_hora DESC";
$result = $conexion->query($sql);

$ventas = [];
$total_general = 0;

while ($row = $result->fetch_assoc()) {

    // 🔥 DECODIFICAR PRODUCTOS
    $productos = [];

    if (!empty($row["productos"])) {

        $json = json_decode($row["productos"], true);

        if (is_array($json)) {
            $productos = $json;
        }
    }

    $ventas[] = [
        "id" => $row["id"],
        "cliente" => $row["cliente"],
        "vendedor" => $row["vendedor"],
        "fecha_hora" => $row["fecha_hora"],
        "total" => floatval($row["total"]),
        "metodo_pago" => $row["metodo_pago"],

        // 🔥 AQUÍ ESTÁ EL CAMBIO CLAVE
        "detalles" => $productos
    ];

    $total_general += floatval($row["total"]);
}

echo json_encode([
    "success" => true,
    "ventas" => $ventas,
    "total_general" => $total_general,
    "rango_texto" => "Todos"
], JSON_UNESCAPED_UNICODE);