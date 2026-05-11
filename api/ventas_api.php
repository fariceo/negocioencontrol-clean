<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$nombre_bd = $_POST['nombre_bd'] ?? '';
$filtro = $_POST['filtro'] ?? 'todos';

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
        "msg" => "Error de conexión BD"
    ]);
    exit;
}

date_default_timezone_set('America/Guayaquil');

$rango_texto = "Todos";

$hoy = date('Y-m-d');
$inicio_semana = date('Y-m-d', strtotime('monday this week'));
$fin_semana = date('Y-m-d', strtotime('sunday this week'));
$inicio_mes = date('Y-m-01');
$fin_mes = date('Y-m-t');

switch ($filtro) {

    case 'hoy':
        $fecha_ini = $hoy;
        $fecha_fin = $hoy;
        $rango_texto = "Hoy";
        break;

    case 'semana':
        $fecha_ini = $inicio_semana;
        $fecha_fin = $fin_semana;
        $rango_texto = "Semana";
        break;

    case 'mes':
        $fecha_ini = $inicio_mes;
        $fecha_fin = $fin_mes;
        $rango_texto = "Mes";
        break;

    default:
        $fecha_ini = "";
        $fecha_fin = "";
        $rango_texto = "Todos";
        break;
}

$where = " WHERE negocio = '$nombre_bd' ";

if (!empty($fecha_ini)) {
    $where .= " AND fecha_hora BETWEEN '$fecha_ini 00:00:00' AND '$fecha_fin 23:59:59' ";
}

$sql = "SELECT * FROM ventas $where ORDER BY fecha_hora DESC";
$result = $conexion->query($sql);

if (!$result) {
    echo json_encode([
        "success" => false,
        "msg" => "Error SQL: " . $conexion->error
    ]);
    exit;
}

$ventas = [];
$total_general = 0;

while ($row = $result->fetch_assoc()) {

    // 🔥 productos guardados como JSON en TEXT
    $productos = json_decode($row["productos"], true);

    if (!is_array($productos)) {
        $productos = [];
    }

    $ventas[] = [
        "id" => $row["id"],
        "cliente" => $row["cliente"],
        "vendedor" => $row["vendedor"],
        "fecha_hora" => $row["fecha_hora"],
        "total" => floatval($row["total"]),
        "metodo_pago" => $row["metodo_pago"],
        "productos" => $productos,
        "correo" => $row["correo"],
        "telefono" => $row["telefono"],
        "direccion" => $row["direccion"],
        "ruc" => $row["ruc"]
    ];

    $total_general += floatval($row["total"]);
}

echo json_encode([
    "success" => true,
    "ventas" => $ventas,
    "total_general" => $total_general,
    "rango_texto" => $rango_texto
], JSON_UNESCAPED_UNICODE);