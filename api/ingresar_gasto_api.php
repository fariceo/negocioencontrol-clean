<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd   = $_POST['nombre_bd'] ?? '';
$usuario = $_POST['usuario'];
$tipo        = $_POST['tipo'] ?? 'gasto';
$descripcion = $_POST['descripcion'] ?? '';
$cantidad    = $_POST['cantidad'] ?? 0;
$precio      = $_POST['precio'] ?? 0;

if (empty($nombre_bd) || empty($descripcion)) {
    echo json_encode([
        "success" => false,
        "msg" => "Faltan datos"
    ]);
    exit;
}

$total = floatval($cantidad) * floatval($precio);

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

if (!$conexion) {
    echo json_encode([
        "success" => false,
        "msg" => "Error de conexión BD"
    ]);
    exit;
}

$sql = "INSERT INTO gastos 
(negocio, usuario, tipo, descripcion, cantidad, precio, fecha) 
VALUES 
('$nombre_bd', '$usuario', '$tipo', '$descripcion', '$cantidad', '$precio', NOW())";

if ($conexion->query($sql)) {

    echo json_encode([
        "success" => true,
        "msg" => "Registro guardado correctamente",
        "total" => $total
    ]);

} else {

    echo json_encode([
        "success" => false,
        "msg" => "Error SQL: " . $conexion->error
    ]);
}
?>