<?php
include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL);
ini_set('display_errors', 1);

$nombre_bd = $_POST['nombre_bd'] ?? null;

if (!$nombre_bd) {
    echo json_encode(["ok"=>false,"msg"=>"Falta nombre_bd"]);
    exit;
}

$id_producto = $_POST['id_producto'] ?? null;
$cantidad    = (int)($_POST['cantidad'] ?? 1);
$usuario     = $_POST['usuario'] ?? 'default_user';

if (!$id_producto || $cantidad < 1) {
    echo json_encode(["ok"=>false,"msg"=>"Datos inválidos"]);
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

if (!$conexion) {
    echo json_encode(["ok"=>false,"msg"=>"Error conexión BD"]);
    exit;
}

$negocio = $conexion->real_escape_string($nombre_bd);
$usuario = $conexion->real_escape_string($usuario);
$id_producto = $conexion->real_escape_string($id_producto);

/* =========================
   VERIFICAR PRODUCTO ACTIVO
========================= */
$check = $conexion->query("
    SELECT id, cantidad 
    FROM carrito 
    WHERE negocio='$negocio'
    AND usuario='$usuario'
    AND id_producto='$id_producto'
    AND estado='activo'
");

if ($check && $check->num_rows > 0) {

    $row = $check->fetch_assoc();
    $nueva = $row['cantidad'] + $cantidad;

    $ok = $conexion->query("
        UPDATE carrito 
        SET cantidad=$nueva 
        WHERE id=".$row['id']
    );

} else {

    $ok = $conexion->query("
        INSERT INTO carrito
        (negocio, usuario, id_producto, cantidad, estado, fecha)
        VALUES
        ('$negocio','$usuario','$id_producto','$cantidad','activo',NOW())
    ");
}

if (!$ok) {
    echo json_encode([
        "ok"=>false,
        "msg"=>"SQL ERROR: ".$conexion->error
    ]);
    exit;
}

echo json_encode([
    "ok"=>true,
    "msg"=>"Agregado al carrito"
]);
?>