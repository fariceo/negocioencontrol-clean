<?php
header('Content-Type: application/json');

ini_set('display_errors', 1);
error_reporting(E_ALL);

// 🔥 CONEXIÓN
include $_SERVER['DOCUMENT_ROOT'] . '/negocioencontrol/core/conexion.php';

// 🔥 GCS
require '/var/www/elpollovolantuso/vendor/autoload.php';
use Google\Cloud\Storage\StorageClient;



// ============================
// DATOS
// ============================
$nombre_bd = $_POST['nombre_bd'] ?? '';

if ($nombre_bd == '') {
    echo json_encode(['ok' => false, 'msg' => 'Nombre BD no enviado']);
    exit;
}

// ============================
// CONEXIÓN
// ============================
try {

    $db = new Conexion();
    $conexion = $db->negocio($nombre_bd);

    if (!$conexion) {
        throw new Exception("Error conexión BD");
    }

    // ============================
    // GCS CONFIG
    // ============================
    $bucketName = 'negocioencontrol';

    $storage = new StorageClient([
        'keyFilePath' => $_SERVER['DOCUMENT_ROOT'] . '/negocioencontrol/negocios/modulos/gcs-key.json'
    ]);

    $bucket = $storage->bucket($bucketName);

    // ============================
    // ACCIÓN
    // ============================
    $action = $_POST['action'] ?? '';

    // =====================================================
    // CREAR PRODUCTO
    // =====================================================
    if ($action === 'crear') {

        $producto = $_POST['producto'] ?? '';
        $codigo = $_POST['codigo_barra'] ?? time();
        $descripcion = $_POST['descripcion'] ?? '';
        $cantidad = floatval($_POST['cantidad'] ?? 0);
        $precio = floatval($_POST['precio'] ?? 0);
        $categoria = $_POST['categoria'] ?? '';
        $stockInicial = floatval($_POST['stock_inicial'] ?? 0);

        if ($producto == '') {
            throw new Exception("Producto vacío");
        }

        $conexion->begin_transaction();

        // ============================
        // 1️⃣ INSERT PRODUCTO
        // ============================
        $stmt = $conexion->prepare("
            INSERT INTO productos (codigo_barra, producto, precio, categoria, stock_inicial)
            VALUES (?,?,?,?,?)
        ");
        $stmt->bind_param("ssdsd", $codigo, $producto, $precio, $categoria, $stockInicial);


        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }
        $id_producto = $stmt->insert_id;
        $stmt->close();

        // ============================
        // 2️⃣ SUBIR IMAGEN
        // ============================
        if (!empty($_FILES['imagen']['tmp_name'])) {

            $fileName = "prod_$id_producto.jpg";

            $bucket->upload(
                fopen($_FILES['imagen']['tmp_name'], 'r'),
                ['name' => "$nombre_bd/productos/$fileName"]
            );

            $imgUrl = "https://storage.googleapis.com/$bucketName/$nombre_bd/productos/$fileName?v=" . time();

            $conexion->query("
                UPDATE productos 
                SET imagen='$imgUrl'
                WHERE id_producto=$id_producto
            ");
        }

        // ============================
        // 3️⃣ INSERT BODEGA
        // ============================
        $stmt = $conexion->prepare("
            INSERT INTO bodega
            (negocio, id_producto, descripcion, cantidad, precio, categoria, stock_inicial, fecha_registro)
            VALUES (?,?,?,?,?,?,?,NOW())
        ");

        $stmt->bind_param(
            "sisddsd",
            $nombre_bd,
            $id_producto,
            $descripcion,
            $cantidad,
            $precio,
            $categoria,
            $stockInicial
        );

        $stmt->execute();
        $stmt->close();

        $conexion->commit();

        echo json_encode([
            'ok' => true,
            'msg' => 'Producto creado correctamente'
        ]);
        exit;
    }

    // =====================================================
    // LISTAR
    // =====================================================
    if ($action === 'listar') {

        $stmt = $conexion->prepare("
            SELECT 
                b.id,
                p.id_producto,
                p.producto,
                p.codigo_barra,
                b.descripcion,
                b.cantidad,
                b.precio,
                b.categoria,
                b.stock_inicial,
                b.fecha_registro,
                COALESCE(p.imagen,'') AS imagen
            FROM bodega b
            INNER JOIN productos p ON p.id_producto = b.id_producto
            WHERE b.negocio = ?
            ORDER BY p.producto ASC
        ");

        $stmt->bind_param("s", $nombre_bd);
        $stmt->execute();
        $res = $stmt->get_result();

        $data = [];

        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }

        echo json_encode(['ok' => true, 'data' => $data]);
        exit;
    }

    // =====================================================
    // ELIMINAR
    // =====================================================
    if ($action === 'eliminar') {

        $id = intval($_POST['id']);

        $stmt = $conexion->prepare("
            SELECT p.imagen, b.id_producto
            FROM bodega b
            INNER JOIN productos p ON p.id_producto = b.id_producto
            WHERE b.id=? AND b.negocio=?
        ");

        $stmt->bind_param("is", $id, $nombre_bd);
        $stmt->execute();
        $res = $stmt->get_result();
        $data = $res->fetch_assoc();

        if ($data && !empty($data['imagen'])) {

            $url = strtok($data['imagen'], '?');
            $path = parse_url($url, PHP_URL_PATH);
            $object = ltrim($path, '/negocioencontrol/');
            $bucket->object($object)->delete();
        }

        $conexion->query("DELETE FROM bodega WHERE id=$id AND negocio='$nombre_bd'");
        $conexion->query("DELETE FROM productos WHERE id_producto=" . $data['id_producto']);

        echo json_encode(['ok' => true, 'msg' => 'Eliminado']);
        exit;
    }

    // =====================================================
    // ACTUALIZAR
    // =====================================================
    if ($action === 'actualizar') {

        $id = intval($_POST['id']);
        $id_producto = intval($_POST['id_producto']);

        $stmt = $conexion->prepare("
            UPDATE productos 
            SET producto=?, precio=?, categoria=?
            WHERE id_producto=?
        ");

        $stmt->bind_param(
            "sdsi",
            $_POST['producto'],
            $_POST['precio'],
            $_POST['categoria'],
            $id_producto
        );
        $stmt->execute();

        $stmt = $conexion->prepare("
            UPDATE bodega 
            SET descripcion=?, cantidad=?, precio=?, categoria=?
            WHERE id=? AND negocio=?
        ");

        $stmt->bind_param(
            "sddsis",
            $_POST['descripcion'],
            $_POST['cantidad'],
            $_POST['precio'],
            $_POST['categoria'],
            $id,
            $nombre_bd
        );

        $stmt->execute();

        echo json_encode(['ok' => true, 'msg' => 'Actualizado']);
        exit;
    }

    // DEFAULT
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);

} catch (Throwable $e) {

    echo json_encode([
        'ok' => false,
        'msg' => $e->getMessage()
    ]);
}