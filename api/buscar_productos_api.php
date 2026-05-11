<?php
include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ======================
// PARAMETROS
// ======================
$nombre_bd = $_POST['nombre_bd'] ?? '';
$texto     = $_POST['texto'] ?? '';

// ======================
// VALIDAR
// ======================
if (empty($nombre_bd)) {

    echo json_encode([
        "success" => false,
        "msg" => "Falta nombre_bd",
        "productos" => []
    ]);

    exit;
}

// ======================
// CONEXION
// ======================
$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

if (!$conexion) {

    echo json_encode([
        "success" => false,
        "msg" => "Error conexión BD",
        "productos" => []
    ]);

    exit;
}

// ======================
// SANITIZAR
// ======================
$texto = trim($conexion->real_escape_string($texto));

// ======================
// SQL
// ======================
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

LEFT JOIN bodega b
ON p.id_producto = b.id_producto

WHERE
    p.producto LIKE '%$texto%'
    OR p.id_producto LIKE '%$texto%'
    OR p.categoria LIKE '%$texto%'

ORDER BY p.producto ASC

LIMIT 50
";

// ======================
// QUERY
// ======================
$result = $conexion->query($sql);

if (!$result) {

    echo json_encode([
        "success" => false,
        "msg" => "Error SQL: " . $conexion->error,
        "productos" => []
    ]);

    exit;
}

// ======================
// ARRAY
// ======================
$productos = [];

while ($row = $result->fetch_assoc()) {

    // 🔥 IMAGEN DEFAULT
    if (empty($row['imagen'])) {

        $row['imagen'] =
        "https://elpollovolantuso.com/negocioencontrol/assets/default.png";
    }

    $productos[] = $row;
}

// ======================
// RESPUESTA
// ======================
echo json_encode([
    "success" => true,
    "productos" => $productos
], JSON_UNESCAPED_UNICODE);
?>