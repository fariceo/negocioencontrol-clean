<?php

header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

require '/var/www/elpollovolantuso/vendor/autoload.php';

use Google\Cloud\Storage\StorageClient;

// =========================
// DATOS
// =========================
$nombre_bd = $_POST['nombre_bd'] ?? '';

$id = intval($_POST['id'] ?? 0);

$id_producto = intval($_POST['id_producto'] ?? 0);

$producto = trim($_POST['producto'] ?? '');

$descripcion = trim($_POST['descripcion'] ?? '');

$cantidad = floatval($_POST['cantidad'] ?? 0);

$precio = floatval($_POST['precio'] ?? 0);

$categoria = trim($_POST['categoria'] ?? '');

$codigo_barra = trim($_POST['codigo_barra'] ?? '');

$stock_inicial = floatval($_POST['stock_inicial'] ?? 0);

// =========================
// VALIDAR
// =========================
if (empty($nombre_bd)) {

    echo json_encode([
        "success" => false,
        "msg" => "Falta nombre_bd"
    ]);

    exit;
}

if (empty($producto)) {

    echo json_encode([
        "success" => false,
        "msg" => "Producto vacío"
    ]);

    exit;
}

// =========================
// CONEXION
// =========================
$db = new Conexion();

$conexion = $db->negocio($nombre_bd);

if (!$conexion) {

    echo json_encode([
        "success" => false,
        "msg" => "Error conexión"
    ]);

    exit;
}

// =========================
// GCS
// =========================
$bucketName = 'negocioencontrol';

$storage = new StorageClient([
    'keyFilePath' =>
    '/var/www/elpollovolantuso/negocioencontrol/negocios/modulos/gcs-key.json'
]);

$bucket = $storage->bucket($bucketName);

// =========================
// TRANSACCION
// =========================
$conexion->begin_transaction();

try {

    // =========================
    // CREAR PRODUCTO
    // =========================
    if ($id_producto == 0) {

        if (empty($codigo_barra)) {
            $codigo_barra = time();
        }

        $stmt = $conexion->prepare("
            INSERT INTO productos
            (
                codigo_barra,
                producto,
                precio,
                categoria,
                stock_inicial
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssdsd",
            $codigo_barra,
            $producto,
            $precio,
            $categoria,
            $stock_inicial
        );

        $stmt->execute();

        $id_producto = $stmt->insert_id;

        $stmt->close();
    }

    // =========================
    // EDITAR PRODUCTO
    // =========================
    else {

        $stmt = $conexion->prepare("
            UPDATE productos SET
            codigo_barra=?,
            producto=?,
            precio=?,
            categoria=?,
            stock_inicial=?
            WHERE id_producto=?
        ");

        $stmt->bind_param(
            "ssdsdi",
            $codigo_barra,
            $producto,
            $precio,
            $categoria,
            $stock_inicial,
            $id_producto
        );

        $stmt->execute();

        $stmt->close();
    }

    // =========================
    // SUBIR IMAGEN
    // =========================
    $imgUrl = "";

    if (
 
    isset($_FILES['imagen']) &&
    !empty($_FILES['imagen']['tmp_name'])

    ) {

        $fileName =
    "prod_" .
    $id_producto .
    "_" .
    time() .
    ".jpg";

        $bucket->upload(

            fopen($_FILES['imagen']['tmp_name'], 'r'),

            [
                'name' =>
                "$nombre_bd/productos/$fileName"
            ]
        );

        $imgUrl =
            "https://storage.googleapis.com/$bucketName/$nombre_bd/productos/$fileName?v=" . time();

        $stmt = $conexion->prepare("
            UPDATE productos
            SET imagen=?
            WHERE id_producto=?
        ");

        $stmt->bind_param(
            "si",
            $imgUrl,
            $id_producto
        );

        $stmt->execute();

        $stmt->close();
    }

    // =========================
    // INSERT BODEGA
    // =========================
    if ($id == 0) {

        $stmt = $conexion->prepare("
            INSERT INTO bodega
            (
                negocio,
                id_producto,
                descripcion,
                cantidad,
                precio,
                categoria,
                stock_inicial,
                fecha_registro
            )
            VALUES
            (
                ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");

        $stmt->bind_param(
            "sisddsd",
            $nombre_bd,
            $id_producto,
            $descripcion,
            $cantidad,
            $precio,
            $categoria,
            $stock_inicial
        );
    }

    // =========================
    // UPDATE BODEGA
    // =========================
    else {

        $stmt = $conexion->prepare("
            UPDATE bodega SET
            descripcion=?,
            cantidad=?,
            precio=?,
            categoria=?,
            stock_inicial=?
            WHERE id=? AND negocio=?
        ");

        $stmt->bind_param(
            "sddsdis",
            $descripcion,
            $cantidad,
            $precio,
            $categoria,
            $stock_inicial,
            $id,
            $nombre_bd
        );
    }

    $stmt->execute();

    $stmt->close();

    $conexion->commit();

    echo json_encode([
        "success" => true,
        "msg" => "Producto guardado"
    ]);

} catch (Exception $e) {

    $conexion->rollback();

    echo json_encode([
        "success" => false,
        "msg" => $e->getMessage()
    ]);
}