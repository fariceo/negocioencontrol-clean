<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';
$categoria = $_POST['categoria'] ?? '';

if (empty($nombre_bd)) {
    echo json_encode([
        "success" => false,
        "msg" => "Falta nombre_bd",
        "productos" => []
    ]);
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

if (!$conexion) {
    echo json_encode([
        "success" => false,
        "msg" => "Error de conexión BD",
        "productos" => []
    ]);
    exit;
}

$sql = "
SELECT 
    p.id_producto,
    p.producto,
    p.precio,
    p.imagen,
    b.descripcion,
    p.categoria,
    COALESCE(b.cantidad, 0) AS stock
FROM productos p
LEFT JOIN bodega b ON p.id_producto = b.id_producto
";

$params = [];

if (!empty($categoria)) {
    $categoria = strtolower(trim($conexion->real_escape_string($categoria)));
    $sql .= " WHERE LOWER(TRIM(p.categoria)) = '$categoria' ";
}

$sql .= " ORDER BY p.producto ASC";

$result = $conexion->query($sql);

if (!$result) {
    echo json_encode([
        "success" => false,
        "msg" => "Error SQL: " . $conexion->error,
        "productos" => []
    ]);
    exit;
}

$productos = [];

while ($row = $result->fetch_assoc()) {

    // 🔥 ASEGURAR IMAGEN SI ESTÁ VACÍA
    if (empty($row['imagen'])) {
        $row['imagen'] = "https://elpollovolantuso.com/negocioencontrol/assets/default.png";
    }

    $productos[] = $row;
}

echo json_encode([
    "success" => true,
    "productos" => $productos
], JSON_UNESCAPED_UNICODE);
?>