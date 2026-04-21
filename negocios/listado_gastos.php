<?php
session_start();
include $_SERVER['DOCUMENT_ROOT']."/negocioencontrol/core/conexion.php";

if (!isset($_SESSION['nombre_bd_negocio'])) {
    echo json_encode([]);
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($_SESSION['nombre_bd_negocio']);

// Tomamos los filtros enviados desde JS
$periodo = $_GET['periodo'] ?? 'todos';
$fechaEspecifica = $_GET['fecha'] ?? '';

// Construimos la consulta base
$sql = "SELECT usuario, tipo, descripcion, cantidad, precio, fecha FROM gastos";

// Creamos condiciones según el filtro
$condiciones = [];

if ($periodo == "hoy") {
    $condiciones[] = "DATE(fecha) = CURDATE()";
} elseif ($periodo == "semana") {
    $condiciones[] = "YEARWEEK(fecha, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($periodo == "mes") {
    $condiciones[] = "MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())";
}

// Si hay una fecha específica, tiene prioridad sobre el periodo
if (!empty($fechaEspecifica)) {
    $condiciones = ["DATE(fecha) = '". $conexion->real_escape_string($fechaEspecifica) ."'"];
}

// Si hay condiciones, las unimos
if ($condiciones) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " ORDER BY fecha DESC";

$result = $conexion->query($sql);

$gastos = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $gastos[] = $row;
    }
}

// Devolvemos JSON
echo json_encode($gastos);