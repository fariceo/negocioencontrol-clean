<?php
header('Content-Type: application/json; charset=utf-8');

// Incluye la conexión a la base de datos
include $_SERVER['DOCUMENT_ROOT'] . '/negocioencontrol/core/conexion.php';

// Obtén los parámetros de la solicitud POST
$nombre_bd = $_POST['nombre_bd'] ?? '';
$filtro = $_POST['filtro'] ?? 'todos';

// Verifica que el nombre de la base de datos no esté vacío
if (empty($nombre_bd)) {
    echo json_encode([
        "success" => false,
        "msg" => "Falta nombre_bd"
    ]);
    exit;
}

// Conexión a la base de datos
$db = new Conexion();
$conexion = $db->negocio($nombre_bd);

// Si no se puede conectar a la base de datos
if (!$conexion) {
    echo json_encode([
        "success" => false,
        "msg" => "Error de conexión BD"
    ]);
    exit;
}

date_default_timezone_set('America/Guayaquil');

// Calcula las fechas de los filtros
$hoy = date('Y-m-d');
$inicio_semana = date('Y-m-d', strtotime('monday this week'));
$fin_semana = date('Y-m-d', strtotime('sunday this week'));
$inicio_mes = date('Y-m-01');
$fin_mes = date('Y-m-t');

$rango_texto = "Todos";
$fecha_ini = '';
$fecha_fin = '';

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
        $rango_texto = "Todos";
        break;
}

$where = " WHERE negocio = '$nombre_bd'";

// Si el filtro no es "todos", agrega la condición de fechas
if (!empty($fecha_ini)) {
    $where .= " AND fecha_hora BETWEEN '$fecha_ini 00:00:00' AND '$fecha_fin 23:59:59' ";
}

// Consulta para obtener los gastos
$sql = "SELECT * FROM gastos $where ORDER BY fecha_hora DESC";
$result = $conexion->query($sql);

// Si hay error en la consulta
if (!$result) {
    echo json_encode([
        "success" => false,
        "msg" => "Error SQL: " . $conexion->error
    ]);
    exit;
}

$gastos = [];
$total_general = 0;

// Recorrer los resultados y formar el array de gastos
while ($row = $result->fetch_assoc()) {

    // Decodificar los productos guardados en formato JSON
    $productos = json_decode($row["productos"], true);
    if (!is_array($productos)) {
        $productos = [];
    }

    $gastos[] = [
        "id" => $row["id"],
        "usuario" => $row["usuario"],
        "descripcion" => $row["descripcion"],
        "fecha_hora" => $row["fecha_hora"],
        "total" => floatval($row["total"]),
        "tipo" => $row["tipo"],
        "productos" => $productos
    ];

    $total_general += floatval($row["total"]);
}

// Devuelve los gastos como respuesta en formato JSON
echo json_encode([
    "success" => true,
    "gastos" => $gastos,
    "total_general" => $total_general,
    "rango_texto" => $rango_texto
], JSON_UNESCAPED_UNICODE);
?>