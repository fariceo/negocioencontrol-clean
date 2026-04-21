<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "../conexion.php";

$codigo = $_GET['codigo'] ?? '';

if ($codigo == "") {
    echo json_encode([
        "success" => false,
        "mensaje" => "Código vacío"
    ]);
    exit;
}

$sql = "SELECT 
            id_producto,
            codigo_barra,
            producto,
            precio,
            categoria,
            stock_inicial,
            imagen
        FROM productos
        WHERE codigo_barra = ?
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $codigo);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    echo json_encode([
        "success" => true,
        "producto" => $row
    ]);

} else {

    echo json_encode([
        "success" => false,
        "mensaje" => "Producto no encontrado"
    ]);
}