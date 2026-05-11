<?php
header('Content-Type: application/json');
include "../core/conexion.php";

$db = new Conexion();
$conexion = $db->central();

$result = $conexion->query("SELECT id_negocio, nombre_negocio FROM negocios WHERE estado='activo'");

$negocios = [];

while ($row = $result->fetch_assoc()) {
    $negocios[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $negocios
]);