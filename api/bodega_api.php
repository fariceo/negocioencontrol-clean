<?php

header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';
$buscar = $_POST['buscar'] ?? '';

if (empty($nombre_bd)) {

    echo json_encode([
        "success" => false,
        "msg" => "Falta nombre_bd"
    ]);
    exit;
}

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
// ELIMINAR
// =========================
if (isset($_POST['eliminar'])) {

    $id = intval($_POST['id']);

    // obtener id_producto
    $stmt = $conexion->prepare("
        SELECT id_producto
        FROM bodega
        WHERE id=?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $res = $stmt->get_result();
    $data = $res->fetch_assoc();

    $stmt->close();

    // eliminar bodega
    $stmt = $conexion->prepare("
        DELETE FROM bodega
        WHERE id=?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // eliminar producto
    if ($data) {

        $stmt = $conexion->prepare("
            DELETE FROM productos
            WHERE id_producto=?
        ");

        $stmt->bind_param(
            "i",
            $data['id_producto']
        );

        $stmt->execute();
        $stmt->close();
    }

    echo json_encode([
        "success" => true,
        "msg" => "Producto eliminado"
    ]);

    exit;
}

// =========================
// GUARDAR / EDITAR
// =========================
if (isset($_POST['guardar'])) {

    $id = intval($_POST['id'] ?? 0);

    $id_producto =
        intval($_POST['id_producto'] ?? 0);

    $producto =
        trim($_POST['producto'] ?? '');

    $descripcion =
        trim($_POST['descripcion'] ?? '');

    $cantidad =
        floatval($_POST['cantidad'] ?? 0);

    $precio =
        floatval($_POST['precio'] ?? 0);

    $categoria =
        trim($_POST['categoria'] ?? '');

    $codigo_barra =
        trim($_POST['codigo_barra'] ?? '');

    $stock_inicial =
        floatval($_POST['stock_inicial'] ?? 0);

    // =========================
    // NUEVO PRODUCTO
    // =========================
    if ($id_producto == 0) {

        $stmt = $conexion->prepare("
            INSERT INTO productos
            (
                codigo_barra,
                producto,
                precio,
                categoria,
                stock_inicial
            )
            VALUES (?,?,?,?,?)
        ");

        $stmt->bind_param(
            "ssdss",
            $codigo_barra,
            $producto,
            $precio,
            $categoria,
            $stock_inicial
        );

        $stmt->execute();

        $id_producto =
            $stmt->insert_id;

        $stmt->close();

        // insertar bodega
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
                ?,?,?,?,?,?,?,NOW()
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

        $stmt->execute();
        $stmt->close();

    } else {

        // =========================
        // EDITAR PRODUCTO
        // =========================
        $stmt = $conexion->prepare("
            UPDATE productos
            SET
                producto=?,
                codigo_barra=?,
                precio=?,
                categoria=?,
                stock_inicial=?
            WHERE id_producto=?
        ");

        $stmt->bind_param(
            "ssdsdi",
            $producto,
            $codigo_barra,
            $precio,
            $categoria,
            $stock_inicial,
            $id_producto
        );

        $stmt->execute();
        $stmt->close();

        $stmt = $conexion->prepare("
            UPDATE bodega
            SET
                descripcion=?,
                cantidad=?,
                precio=?,
                categoria=?,
                stock_inicial=?
            WHERE id=?
        ");

        $stmt->bind_param(
            "sddsdi",
            $descripcion,
            $cantidad,
            $precio,
            $categoria,
            $stock_inicial,
            $id
        );

        $stmt->execute();
        $stmt->close();
    }

    echo json_encode([
        "success" => true,
        "msg" => "Producto guardado"
    ]);

    exit;
}

// =========================
// LISTAR
// =========================
$sql = "
SELECT
    b.id,
    b.id_producto,
    p.producto,
    p.codigo_barra,
    p.imagen,
    b.descripcion,
    b.cantidad,
    b.precio,
    b.categoria,
    b.stock_inicial,
    b.fecha_registro

FROM bodega b

INNER JOIN productos p
ON p.id_producto = b.id_producto

WHERE b.negocio = ?
";

if (!empty($buscar)) {

    $sql .= "
    AND (
        p.producto LIKE ?
        OR p.codigo_barra LIKE ?
        OR b.descripcion LIKE ?
    )
    ";
}

$sql .= "
ORDER BY p.producto ASC
";

$stmt = $conexion->prepare($sql);

if (!empty($buscar)) {

    $like = "%$buscar%";

    $stmt->bind_param(
        "ssss",
        $nombre_bd,
        $like,
        $like,
        $like
    );

} else {

    $stmt->bind_param(
        "s",
        $nombre_bd
    );
}

$stmt->execute();

$result = $stmt->get_result();

$productos = [];

while ($row = $result->fetch_assoc()) {

    $productos[] = [

        "id" => $row['id'],
        "id_producto" => $row['id_producto'],

        "producto" => $row['producto'],
        "codigo_barra" => $row['codigo_barra'],

        "descripcion" => $row['descripcion'],

        "cantidad" => floatval($row['cantidad']),
        "precio" => floatval($row['precio']),

        "categoria" => $row['categoria'],

        "stock_inicial" =>
            floatval($row['stock_inicial']),

        "fecha_registro" =>
            $row['fecha_registro'],

        "imagen" =>
            $row['imagen'] ?? ""
    ];
}

echo json_encode([
    "success" => true,
    "productos" => $productos
], JSON_UNESCAPED_UNICODE);