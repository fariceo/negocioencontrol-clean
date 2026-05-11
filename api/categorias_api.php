<?php
header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';

if (empty($nombre_bd)) {
    echo json_encode(["success"=>false,"msg"=>"Falta BD"]);
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

$sql = "
SELECT 
    p.categoria,

    MAX(CASE WHEN rn = 1 THEN imagen END) AS img1,
    MAX(CASE WHEN rn = 2 THEN imagen END) AS img2,
    MAX(CASE WHEN rn = 3 THEN imagen END) AS img3

FROM (
    SELECT 
        categoria,
        imagen,
        ROW_NUMBER() OVER (PARTITION BY categoria ORDER BY id_producto DESC) AS rn
    FROM productos
    WHERE imagen IS NOT NULL AND imagen != ''
) p

GROUP BY p.categoria
ORDER BY p.categoria ASC
";

$result = $conexion->query($sql);

$categorias = [];

while ($row = $result->fetch_assoc()) {

    $categorias[] = [
        "nombre" => $row["categoria"],
        "imagenes" => [
            $row["img1"],
            $row["img2"],
            $row["img3"]
        ]
    ];
}

echo json_encode([
    "success" => true,
    "categorias" => $categorias
], JSON_UNESCAPED_UNICODE);
?>