<?php
session_start();
include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['nombre_bd_negocio'])) {
    echo json_encode(['ok'=>false,'mensaje'=>'Sesión expirada']);
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($_SESSION['nombre_bd_negocio']);

$usuario = $_POST['usuario'] ?? $_SESSION['usuario'];
$accion = $_GET['accion'] ?? '';

$input = json_decode(file_get_contents("php://input"), true);

// ===================== CARGAR =====================
if ($accion == "cargar") {

    $res = $conexion->query("
        SELECT 
            c.id,
            c.id_producto,
            p.producto,
            p.precio,
            c.cantidad
        FROM carrito c
        JOIN productos p ON p.id_producto = c.id_producto
        WHERE c.usuario='$usuario'
        AND c.estado='activo'
    ");

    $data = [];

    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode($data);
    exit;
}

// ===================== AGREGAR =====================
if ($accion == "agregar") {

    $id_producto = $input['id_producto'] ?? 0;
    $cantidad = $input['cantidad'] ?? 1;

    if ($id_producto == 0) {
        echo json_encode(['ok'=>false]);
        exit;
    }

    // verificar si existe
    $check = $conexion->query("
        SELECT id, cantidad 
        FROM carrito 
        WHERE usuario='$usuario'
        AND id_producto=$id_producto
        AND estado='activo'
    ");

    if ($check->num_rows > 0) {

        $row = $check->fetch_assoc();
        $nueva = $row['cantidad'] + $cantidad;

        $conexion->query("
            UPDATE carrito 
            SET cantidad=$nueva 
            WHERE id=".$row['id']
        );

    } else {

        $conexion->query("
            INSERT INTO carrito 
            (usuario,id_producto,cantidad,estado,fecha)
            VALUES 
            ('$usuario',$id_producto,$cantidad,'activo',NOW())
        ");
    }

    echo json_encode(['ok'=>true]);
    exit;
}

// ===================== MODIFICAR =====================
if ($accion == "modificar") {

    $id = $input['id'] ?? 0;
    $cantidad = $input['cantidad'] ?? 1;

    $conexion->query("
        UPDATE carrito 
        SET cantidad=$cantidad 
        WHERE id=$id 
        AND usuario='$usuario'
    ");

    echo json_encode(['ok'=>true]);
    exit;
}

// ===================== ELIMINAR =====================
if ($accion == "eliminar") {

    $id = $input['id'] ?? 0;

    $conexion->query("
        DELETE FROM carrito 
        WHERE id=$id 
        AND usuario='$usuario'
    ");

    echo json_encode(['ok'=>true]);
    exit;
}

echo json_encode(['ok'=>false,'mensaje'=>'Acción no válida']);
?>