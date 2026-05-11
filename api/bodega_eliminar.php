<?php

header('Content-Type: application/json');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';
$id = intval($_POST['id'] ?? 0);

if (empty($nombre_bd) || $id <= 0) {

    echo json_encode([
        "success" => false,
        "msg" => "Datos inválidos"
    ]);

    exit;
}

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

$stmt = $conexion->prepare("
    DELETE FROM bodega
    WHERE id=?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "msg" => "Producto eliminado"
    ]);

} else {

    echo json_encode([
        "success" => false,
        "msg" => "Error al eliminar"
    ]);
}