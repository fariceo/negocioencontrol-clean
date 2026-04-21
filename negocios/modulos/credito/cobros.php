<?php
session_start();
include $_SERVER['DOCUMENT_ROOT'].'/negocioencontrol/core/conexion.php';

if (!isset($_SESSION['nombre_bd_negocio'])) {
    echo "<p>No autorizado</p>";
    exit;
}

$db = new Conexion();
$conexion = $db->negocio($_SESSION['nombre_bd_negocio']);

$error = "";
$redirigir = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $busqueda = trim($_POST['busqueda'] ?? '');

    if ($busqueda === '') {
        $error = "Ingrese cédula o usuario";
    } else {

        $busqueda_esc = $conexion->real_escape_string($busqueda);

        $res = $conexion->query("
            SELECT usuario
            FROM saldo_pendiente
            WHERE usuario = '$busqueda_esc'
               OR cedula  = '$busqueda_esc'
            LIMIT 1
        ");

        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();

            // MISMA RUTA Y COMPORTAMIENTO QUE ventas.php
            $redirigir = "/negocioencontrol/negocios/modulos/credito/ficha_credito.php?usuario="
                        . urlencode($row['usuario']);
        } else {
            $error = "Cliente no encontrado";
        }
    }
}
?>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<div class="cobros-container">
    <h2>💳 Cobros / Crédito</h2>

    <form method="POST">
        <input
            type="text"
            name="busqueda"
            placeholder="Cédula o usuario"
            autofocus
            required
        >
        <button type="submit">Buscar</button>
    </form>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
</div>

<?php if ($redirigir): ?>
<script>
    // Navegación real del navegador (NO rompe index.php)
    window.location.href = "<?= $redirigir ?>";
</script>
<?php endif; ?>

<style>
.cobros-container {
    max-width: 360px;
    margin: 40px auto;
    padding: 20px;
    border-radius: 10px;
    background: #f8f9fa;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    text-align: center;
}

.cobros-container h2 {
    margin-bottom: 15px;
    color: #2c3e50;
}

.cobros-container input {
    width: 100%;
    padding: 10px;
    margin-bottom: 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 0.95em;
}

.cobros-container button {
    width: 100%;
    padding: 10px;
    background: #2980b9;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.95em;
}

.cobros-container button:hover {
    background: #1f6391;
}

.error {
    margin-top: 10px;
    color: #c0392b;
    font-weight: bold;
}
</style>

<script>
function initModulo(){
    console.log("Módulo Cobros cargado");
}
</script>
