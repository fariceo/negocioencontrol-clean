<?php
header('Content-Type: application/json; charset=utf-8');
ob_start();

include "../core/conexion.php";

$db = new Conexion();
$conexionCentral = $db->central();

if (!$conexionCentral) {
    echo json_encode([
        "success" => false,
        "message" => "Sin conexión central"
    ]);
    exit;
}

/* =========================
   DATOS
========================= */
$correo = trim($_POST['correo'] ?? '');
$password = $_POST['password'] ?? '';
$id_negocio = isset($_POST['id_negocio']) ? (int)$_POST['id_negocio'] : 0;

/* VALIDACIÓN */
if ($correo == '' || $password == '' || $id_negocio <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Faltan datos o negocio inválido"
    ]);
    exit;
}

/* =========================
   CHECK CORREO
========================= */
$stmt = $conexionCentral->prepare(
    "SELECT id_usuario FROM usuarios_central WHERE correo = ?"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Error prepare correo",
        "error" => $conexionCentral->error
    ]);
    exit;
}

$stmt->bind_param("s", $correo);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Correo ya existe"
    ]);
    exit;
}

/* =========================
   CHECK NEGOCIO
========================= */
$stmt = $conexionCentral->prepare(
    "SELECT nombre_bd FROM negocios WHERE id_negocio = ? AND estado='activo'"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Error prepare negocio",
        "error" => $conexionCentral->error
    ]);
    exit;
}

$stmt->bind_param("i", $id_negocio);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode([
        "success" => false,
        "message" => "Negocio no válido"
    ]);
    exit;
}

$negocio = $res->fetch_assoc();
$nombre_bd = $negocio['nombre_bd'];

/* =========================
   PASSWORD HASH
========================= */
$hash = password_hash($password, PASSWORD_BCRYPT);

/* =========================
   INSERT CENTRAL
========================= */
$rol = "cliente";

$sql = "INSERT INTO usuarios_central 
(correo, `password`, id_negocio, rol, estado, creado_en)
VALUES (?, ?, ?, ?, 'activo', NOW())";

$stmt = $conexionCentral->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "ERROR PREPARE CENTRAL",
        "error" => $conexionCentral->error
    ]);
    exit;
}

$stmt->bind_param("ssis", $correo, $hash, $id_negocio, $rol);

if (!$stmt->execute()) {
    echo json_encode([
        "success" => false,
        "message" => "ERROR INSERT CENTRAL",
        "error" => $stmt->error
    ]);
    exit;
}

/* =========================
   BD NEGOCIO (OPCIONAL)
========================= */
$conexionNegocio = $db->negocio($nombre_bd);

if ($conexionNegocio) {
    $nombre = explode("@", $correo)[0];

    $stmt = $conexionNegocio->prepare(
        "INSERT INTO usuarios (nombre, correo, password, rol, creado_en)
         VALUES (?, ?, ?, ?, NOW())"
    );

    if ($stmt) {
        $stmt->bind_param("ssss", $nombre, $correo, $hash, $rol);
        $stmt->execute();
    }
}

/* =========================
   OK
========================= */
echo json_encode([
    "success" => true,
    "message" => "Usuario registrado correctamente"
]);

exit;