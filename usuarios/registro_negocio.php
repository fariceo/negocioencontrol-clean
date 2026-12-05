
<?php
$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $conexion = null;
    $nombre_bd = null;
    $dbCreada = false;
    $id_negocio = null;
    $id_usuario = null;

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        require_once __DIR__ . '/../core/conexion.php';

        $objConexion = new Conexion();
        $conexion = $objConexion->central();

        // Datos del formulario
        $nombre_negocio = trim($_POST['nombre_negocio'] ?? '');
        $correo_admin = trim($_POST['correo_admin'] ?? '');
        $contraseña_admin = $_POST['contraseña_admin'] ?? '';

        if ($nombre_negocio === '' || $correo_admin === '' || $contraseña_admin === '') {
            throw new Exception("Por favor completa todos los campos.");
        }

        if (mb_strlen($nombre_negocio, 'UTF-8') > 100) {
            throw new Exception("El nombre del negocio no puede superar 100 caracteres.");
        }

        if (!filter_var($correo_admin, FILTER_VALIDATE_EMAIL) || strlen($correo_admin) > 100) {
            throw new Exception("El correo electrónico no es válido.");
        }

        // Evitar duplicados de negocio
        $stmt = $conexion->prepare(
            "SELECT id_negocio FROM negocios WHERE nombre_negocio = ? LIMIT 1"
        );
        $stmt->bind_param("s", $nombre_negocio);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("Ya existe un negocio con ese nombre.");
        }
        $stmt->close();

        // Evitar duplicados de correo
        $stmt = $conexion->prepare(
            "SELECT id_usuario FROM usuarios_central WHERE correo = ? LIMIT 1"
        );
        $stmt->bind_param("s", $correo_admin);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("Ese correo ya está registrado.");
        }
        $stmt->close();

        // Generar nombre seguro para la base de datos
        $nombre_normalizado = @iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $nombre_negocio
        );

        if ($nombre_normalizado === false) {
            $nombre_normalizado = $nombre_negocio;
        }

        $nombre_normalizado = strtolower($nombre_normalizado);
        $nombre_normalizado = preg_replace('/[^a-z0-9]+/', '_', $nombre_normalizado);
        $nombre_normalizado = trim($nombre_normalizado, '_');

        if ($nombre_normalizado === '') {
            $nombre_normalizado = 'nuevo_negocio';
        }

        $nombre_bd = 'negocio_' . substr($nombre_normalizado, 0, 55);

        // No adoptar ni sobrescribir una BD existente
        $stmt = $conexion->prepare(
            "SELECT SCHEMA_NAME
             FROM information_schema.SCHEMATA
             WHERE SCHEMA_NAME = ?"
        );
        $stmt->bind_param("s", $nombre_bd);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception(
                "Ya existe una base de datos con el nombre generado. "
                . "Revisa el nombre del negocio antes de continuar."
            );
        }
        $stmt->close();


// Obtener automáticamente las tablas de la plantilla maestra
$tablas = [];

$stmtTablas = $conexion->prepare(
    "SELECT TABLE_NAME
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = 'negocio_control_maestro'
     AND TABLE_TYPE = 'BASE TABLE'

     -- Excluir tablas internas de administración de la plataforma
     AND TABLE_NAME NOT IN (
         'catalogo_modulos',
         'versiones_modulos',
         'modulo_tablas',
         'negocio_modulos',
         'migraciones_modulos'
     )

     ORDER BY TABLE_NAME"
);

$stmtTablas->execute();

$resultadoTablas = $stmtTablas->get_result();

while ($filaTabla = $resultadoTablas->fetch_assoc()) {
    $tablas[] = $filaTabla['TABLE_NAME'];
}

$stmtTablas->close();

// Comprobar que existan tablas para crear el negocio
if (count($tablas) === 0) {
    throw new Exception(
        "No se encontraron tablas de negocio en negocio_control_maestro."
    );
}


        // Consultar catálogo oficial de módulos
        $resultadoModulos = $conexion->query(
            "SELECT id_modulo, codigo, nombre, icono, ruta, orden
             FROM negocio_control_maestro.catalogo_modulos
             WHERE disponible = 1
             ORDER BY orden, id_modulo"
        );

        $modulos = [];

        while ($modulo = $resultadoModulos->fetch_assoc()) {
            $modulos[] = $modulo;
        }

        if (count($modulos) === 0) {
            throw new Exception("No hay módulos disponibles en el catálogo maestro.");
        }

        // Registrar negocio y usuario central
        $conexion->begin_transaction();

        $stmt = $conexion->prepare(
            "INSERT INTO negocios
             (nombre_negocio, nombre_bd, plan, estado)
             VALUES (?, ?, 'Básico', 'activo')"
        );

        $stmt->bind_param("ss", $nombre_negocio, $nombre_bd);
        $stmt->execute();

        $id_negocio = $conexion->insert_id;
        $stmt->close();

        // Registrar administrador central
        $hash_pass = password_hash($contraseña_admin, PASSWORD_BCRYPT);

        if ($hash_pass === false) {
            throw new Exception("No se pudo proteger la contraseña.");
        }

        $stmt = $conexion->prepare(
            "INSERT INTO usuarios_central
             (correo, password, id_negocio, rol, estado)
             VALUES (?, ?, ?, 'admin', 'activo')"
        );

        $stmt->bind_param("ssi", $correo_admin, $hash_pass, $id_negocio);
        $stmt->execute();

        $id_usuario = $conexion->insert_id;
        $stmt->close();

        // Crear base de datos independiente
        $conexion->query(
            "CREATE DATABASE `$nombre_bd`
             CHARACTER SET utf8mb4
             COLLATE utf8mb4_unicode_ci"
        );

        $dbCreada = true;

        // Copiar automáticamente las estructuras vacías
foreach ($tablas as $tabla) {

    // Escapar identificadores SQL
    $tablaSQL = str_replace('`', '``', $tabla);

    $conexion->query(
        "CREATE TABLE `$nombre_bd`.`$tablaSQL`
         LIKE `negocio_control_maestro`.`$tablaSQL`"
    );
}

        // Preparar inserción del menú del negocio
        $stmtMenu = $conexion->prepare(
            "INSERT INTO `$nombre_bd`.ajustes_menu
             (modulo, etiqueta, icono, ruta, habilitado, orden)
             VALUES (?, ?, ?, ?, 1, ?)"
        );

        // Preparar registro de módulos instalados
        $stmtNegocioModulo = $conexion->prepare(
            "INSERT INTO negocio_control_maestro.negocio_modulos
             (id_negocio, id_modulo, id_version_instalada,
              estado, fecha_instalacion)
             VALUES (?, ?, NULL, 'instalado', NOW())"
        );

        foreach ($modulos as $modulo) {

            $codigo = $modulo['codigo'];
            $nombre = $modulo['nombre'];
            $icono = $modulo['icono'];
            $ruta = $modulo['ruta'];
            $orden = (int)$modulo['orden'];
            $id_modulo = (int)$modulo['id_modulo'];

            // Agregar módulo al menú de este negocio
            $stmtMenu->bind_param(
                "ssssi",
                $codigo,
                $nombre,
                $icono,
                $ruta,
                $orden
            );

            $stmtMenu->execute();

            // Registrar módulo instalado
            // La versión queda NULL hasta publicar versiones iniciales
            $stmtNegocioModulo->bind_param(
                "ii",
                $id_negocio,
                $id_modulo
            );

            $stmtNegocioModulo->execute();
        }

        $stmtMenu->close();
        $stmtNegocioModulo->close();

        // Confirmar operación
        $conexion->commit();

        $mensaje = "Negocio registrado correctamente. "
                 . "Se creó su base de datos desde la plantilla maestra "
                 . "y se instalaron los módulos disponibles.";

    } catch (Throwable $e) {

        // Registrar el error técnico en el log del servidor
        error_log("Error registro_negocio.php: " . $e->getMessage());

        // Eliminar la base nueva si llegó a crearse
        if ($conexion instanceof mysqli) {

            if ($dbCreada && $nombre_bd !== null) {
                try {
                    $conexion->query("DROP DATABASE IF EXISTS `$nombre_bd`");
                } catch (Throwable $errorLimpieza) {
                    error_log("Error eliminando BD de registro fallido: " . $errorLimpieza->getMessage());
                }
            }

            // Eliminar solamente los registros creados en este intento
            if ($id_negocio !== null) {
                try {
                    $conexion->begin_transaction();

                    if ($id_usuario !== null) {
                        $stmt = $conexion->prepare(
                            "DELETE FROM usuarios_central WHERE id_usuario = ?"
                        );
                        $stmt->bind_param("i", $id_usuario);
                        $stmt->execute();
                        $stmt->close();
                    }

                    $stmt = $conexion->prepare(
                        "DELETE FROM negocios WHERE id_negocio = ?"
                    );
                    $stmt->bind_param("i", $id_negocio);
                    $stmt->execute();
                    $stmt->close();

                    $conexion->commit();

                } catch (Throwable $errorLimpieza) {
                    try {
                        $conexion->rollback();
                    } catch (Throwable $ignorado) {
                    }

                    error_log("Error limpiando registros centrales: " . $errorLimpieza->getMessage());
                }
            } else {
                try {
                    $conexion->rollback();
                } catch (Throwable $ignorado) {
                }
            }
        }

        $mensaje = $e->getMessage();
    }

    if ($conexion instanceof mysqli) {
        $conexion->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Negocio y Usuario</title>
    <style>
        body { font-family: Arial; margin: 50px; }
        form { max-width: 400px; margin: auto; }
        input, button { width: 100%; padding: 10px; margin: 5px 0; box-sizing: border-box; }
        .mensaje { text-align: center; color: green; margin-bottom: 20px; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="mensaje">
    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
</div>

<form id="registroForm" method="POST">
    <h2>Registrar Negocio</h2>

    <input
        type="text"
        name="nombre_negocio"
        placeholder="Nombre del negocio"
        maxlength="100"
        required
    >

    <h2>Registrar Usuario Admin</h2>

    <input
        type="email"
        name="correo_admin"
        placeholder="Correo del admin"
        maxlength="100"
        required
    >

    <input
        type="password"
        name="contraseña_admin"
        placeholder="Contraseña"
        required
    >

    <button type="submit">Registrar</button>
</form>

<script>
document.getElementById('registroForm').addEventListener('submit', function(e) {
    const form = e.target;

    if (
        !form.nombre_negocio.value.trim() ||
        !form.correo_admin.value.trim() ||
        !form.contraseña_admin.value
    ) {
        alert("Completa todos los campos.");
        e.preventDefault();
    }
});
</script>

</body>
</html>
