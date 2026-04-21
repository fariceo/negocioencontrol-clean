<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['nombre_bd_negocio'])) {
    echo "No autorizado";
    exit;
}

include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

$db = new Conexion();
$conexion = $db->negocio($_SESSION['nombre_bd_negocio']);

if (!$conexion) {
    echo "Error al conectar a la BD";
    exit;
}

$idVenta = $_POST['id'] ?? '';
$nuevaFecha = $_POST['fecha'] ?? '';

if (!$idVenta || !$nuevaFecha) {
    echo "Faltan parámetros";
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $nuevaFecha)) {
    echo "Formato inválido (YYYY-MM-DD HH:MM:SS)";
    exit;
}

$idVenta = $conexion->real_escape_string($idVenta);
$nuevaFecha = $conexion->real_escape_string($nuevaFecha);

$query = "UPDATE ventas 
          SET fecha_hora = '$nuevaFecha' 
          WHERE id = '$idVenta' 
            AND negocio = '{$_SESSION['nombre_bd_negocio']}'";

if ($conexion->query($query)) {
    echo "OK";
} else {
    echo "Error al actualizar: " . $conexion->error;
}
?>
