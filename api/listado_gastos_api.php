<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'] . '/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';

if (empty($nombre_bd)) {
    echo json_encode([
        "success" => false,
        "msg" => "Falta nombre_bd"
    ]);
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

if (!$conexion) {
    echo json_encode([
        "success" => false,
        "msg" => "Error de conexión BD"
    ]);
    exit;
}

$sql = "SELECT * FROM gastos WHERE negocio = '$nombre_bd' ORDER BY fecha DESC";
$result = $conexion->query($sql);

if (!$result) {
    echo json_encode([
        "success" => false,
        "msg" => "Error SQL: " . $conexion->error
    ]);
    exit;
}

$gastos = [];

while ($row = $result->fetch_assoc()) {
    $gastos[] = [
        "id" => $row["id"],
        "descripcion" => $row["descripcion"],
        "usuario" => $row["usuario"], // 👈 NUEVO
        "monto" => floatval($row["total"]),
        "fecha" => $row["fecha"]
    ];
}

echo json_encode([
    "success" => true,
    "gastos" => $gastos
], JSON_UNESCAPED_UNICODE);
?>