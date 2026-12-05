
<?php
session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/negocioencontrol/core/conexion.php';

if (!isset($_SESSION['nombre_bd_negocio'])) {
    die("<p style='color:red;text-align:center;'>Sesión no válida</p>");
}

$negocio = $_SESSION['nombre_bd_negocio'];

if (!preg_match('/^[a-zA-Z0-9_]+$/', $negocio)) {
    die("Nombre de base de datos no válido.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Conexión central
    $objConexion = new Conexion();
    $conexionCentral = $objConexion->central();

    // Conexión del negocio actual
    $objConexionNegocio = new Conexion();
    $conexion = $objConexionNegocio->negocio($negocio);

    // Identificar el negocio en la base central
    $stmt = $conexionCentral->prepare("
        SELECT id_negocio
        FROM negocios
        WHERE nombre_bd = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $negocio);
    $stmt->execute();

    $filaNegocio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$filaNegocio) {
        throw new Exception("No se encontró el negocio en el registro central.");
    }

    $id_negocio = (int)$filaNegocio['id_negocio'];

} catch (Throwable $e) {
    die("Error de conexión: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

// --------------------------------------------------
// FUNCIÓN PARA REGISTRAR EL MÓDULO EN EL CONTROL
// CENTRAL
// --------------------------------------------------

function registrarModuloNegocio($conexionCentral, $id_negocio, $id_modulo) {

    $stmt = $conexionCentral->prepare("
        INSERT INTO negocio_control_maestro.negocio_modulos
        (id_negocio, id_modulo, id_version_instalada, estado, fecha_instalacion)
        VALUES (?, ?, NULL, 'instalado', NOW())
        ON DUPLICATE KEY UPDATE
            estado = 'instalado',
            actualizado_en = CURRENT_TIMESTAMP
    ");

    $stmt->bind_param("ii", $id_negocio, $id_modulo);
    $stmt->execute();
    $stmt->close();
}

// --------------------------------------------------
// PETICIONES AJAX
// --------------------------------------------------

if (isset($_POST['accion'])) {

    try {

        $accion = $_POST['accion'];
        $modulo = trim($_POST['modulo'] ?? '');

        // ------------------------------------------
        // AGREGAR MÓDULO
        // ------------------------------------------

        if ($accion === "agregar") {

            if ($modulo === '') {
                throw new Exception("Módulo no válido.");
            }

            // Consultar catálogo oficial
            $stmt = $conexionCentral->prepare("
                SELECT id_modulo, codigo, nombre, icono, ruta
                FROM negocio_control_maestro.catalogo_modulos
                WHERE codigo = ?
                AND disponible = 1
                LIMIT 1
            ");

            $stmt->bind_param("s", $modulo);
            $stmt->execute();

            $datosModulo = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$datosModulo) {
                throw new Exception("El módulo no existe o no está disponible.");
            }

            // Comprobar si ya existe en el menú
            $stmt = $conexion->prepare("
                SELECT id
                FROM ajustes_menu
                WHERE modulo = ?
                LIMIT 1
            ");

            $stmt->bind_param("s", $modulo);
            $stmt->execute();

            $existe = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existe) {
                throw new Exception("El módulo ya está agregado. Puedes habilitarlo si está desactivado.");
            }

            // Obtener siguiente orden
            $resultado = $conexion->query("
                SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente
                FROM ajustes_menu
            ");

            $orden = (int)$resultado->fetch_assoc()['siguiente'];

            // Agregar al menú del negocio
            $stmt = $conexion->prepare("
                INSERT INTO ajustes_menu
                (modulo, etiqueta, icono, ruta, habilitado, orden)
                VALUES (?, ?, ?, ?, 1, ?)
            ");

            $stmt->bind_param(
                "ssssi",
                $datosModulo['codigo'],
                $datosModulo['nombre'],
                $datosModulo['icono'],
                $datosModulo['ruta'],
                $orden
            );

            $stmt->execute();
            $stmt->close();

            // Registrar en negocio_modulos
            registrarModuloNegocio(
                $conexionCentral,
                $id_negocio,
                (int)$datosModulo['id_modulo']
            );

            exit("ok");
        }

        // ------------------------------------------
        // HABILITAR MÓDULO
        // ------------------------------------------

        if ($accion === "habilitar") {

            if ($modulo === '') {
                throw new Exception("Módulo no válido.");
            }

            $stmt = $conexion->prepare("
                UPDATE ajustes_menu
                SET habilitado = 1
                WHERE modulo = ?
            ");

            $stmt->bind_param("s", $modulo);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {

                $stmt->close();

                $stmt = $conexion->prepare("
                    SELECT id
                    FROM ajustes_menu
                    WHERE modulo = ?
                    LIMIT 1
                ");

                $stmt->bind_param("s", $modulo);
                $stmt->execute();

                $existe = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if (!$existe) {
                    throw new Exception("El módulo no está agregado.");
                }

            } else {
                $stmt->close();
            }

            // Recuperar ID oficial del módulo
            $stmt = $conexionCentral->prepare("
                SELECT id_modulo
                FROM negocio_control_maestro.catalogo_modulos
                WHERE codigo = ?
                AND disponible = 1
                LIMIT 1
            ");

            $stmt->bind_param("s", $modulo);
            $stmt->execute();

            $datos = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$datos) {
                throw new Exception("No se encontró el módulo en el catálogo maestro.");
            }

            registrarModuloNegocio(
                $conexionCentral,
                $id_negocio,
                (int)$datos['id_modulo']
            );

            exit("ok");
        }

        // ------------------------------------------
        // DESHABILITAR MÓDULO
        // ------------------------------------------

        if ($accion === "deshabilitar") {

            if ($modulo === '') {
                throw new Exception("Módulo no válido.");
            }

            // No borrar: conservar estructuras y datos
            $stmt = $conexion->prepare("
                UPDATE ajustes_menu
                SET habilitado = 0
                WHERE modulo = ?
            ");

            $stmt->bind_param("s", $modulo);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {

                $stmt->close();

                $stmt = $conexion->prepare("
                    SELECT id
                    FROM ajustes_menu
                    WHERE modulo = ?
                    LIMIT 1
                ");

                $stmt->bind_param("s", $modulo);
                $stmt->execute();

                $existe = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if (!$existe) {
                    throw new Exception("El módulo no está agregado.");
                }

            } else {
                $stmt->close();
            }

            exit("ok");
        }

        // ------------------------------------------
        // CAMBIAR ORDEN
        // ------------------------------------------

        if ($accion === "orden") {

            if (!empty($_POST['orden']) && is_array($_POST['orden'])) {

                $stmt = $conexion->prepare("
                    UPDATE ajustes_menu
                    SET orden = ?
                    WHERE modulo = ?
                ");

                foreach ($_POST['orden'] as $pos => $mod) {

                    $orden = (int)$pos;
                    $mod = trim($mod);

                    if ($mod === '') {
                        continue;
                    }

                    $stmt->bind_param("is", $orden, $mod);
                    $stmt->execute();
                }

                $stmt->close();
            }

            exit("ok");
        }

        throw new Exception("Acción no válida.");

    } catch (Throwable $e) {

        error_log("Error modulos_adicionales.php: " . $e->getMessage());

        http_response_code(400);
        exit("Error: " . $e->getMessage());
    }
}

// --------------------------------------------------
// CATÁLOGO DE MÓDULOS DESDE LA BASE MAESTRA
// --------------------------------------------------

$modulos_disponibles = [];

$resPlantilla = $conexionCentral->query("
    SELECT id_modulo, codigo, nombre, icono, ruta, orden
    FROM negocio_control_maestro.catalogo_modulos
    WHERE disponible = 1
    ORDER BY orden ASC, nombre ASC
");

while ($fila = $resPlantilla->fetch_assoc()) {
    $modulos_disponibles[] = $fila;
}

// --------------------------------------------------
// MÓDULOS INSTALADOS EN ESTE NEGOCIO
// --------------------------------------------------

$modulos_agregados = [];

$res = $conexion->query("
    SELECT modulo, habilitado
    FROM ajustes_menu
    ORDER BY orden ASC
");

while ($row = $res->fetch_assoc()) {
    $modulos_agregados[$row['modulo']] = (int)$row['habilitado'];
}
?>

<style>
#modulos_admin {
    font-family: Arial;
    margin: 0;
    padding: 0;
}

#modulos_admin h2 {
    background: #34495e;
    color: #fff;
    padding: 10px;
    margin: 0;
    border-radius: 6px;
}

#modulos_admin p {
    margin: 5px 0 12px;
}

#modulos_admin .modulo {
    border: 1px solid #ccc;
    padding: 12px;
    margin-bottom: 10px;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f9f9f9;
    cursor: grab;
}

#modulos_admin .modulo.dragging {
    opacity: .5;
}

#modulos_admin button {
    padding: 6px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

#modulos_admin button.agregar {
    background: #28a745;
    color: #fff;
}

#modulos_admin button.habilitar {
    background: #28a745;
    color: #fff;
}

#modulos_admin button.deshabilitar {
    background: #dc3545;
    color: #fff;
}

.notify-box {
    position: fixed;
    top: 20px;
    right: 20px;
    min-width: 220px;
    display: flex;
    align-items: center;
    gap: 10px;
    background: #2ecc71;
    color: white;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    z-index: 99999;
    opacity: 0;
    transform: translateY(-15px);
    transition: opacity .3s ease, transform .3s ease;
    pointer-events: none;
}

.notify-box.error {
    background: #e74c3c;
}

.show-msg {
    opacity: 1;
    transform: translateY(0);
    pointer-events: auto;
}
</style>

<div id="modulos_admin">

    <h2>⚙ Gestionar Módulos Avanzado</h2>

    <p>Arrastra módulos para reordenarlos. Agrega, habilita o deshabilita módulos.</p>

    <div id="lista_modulos">

        <?php foreach ($modulos_disponibles as $m): ?>

            <?php
            $codigo = $m['codigo'];
            $existe = array_key_exists($codigo, $modulos_agregados);
            $habilitado = $existe && $modulos_agregados[$codigo] === 1;
            ?>

            <div
                class="modulo"
                draggable="true"
                data-modulo="<?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?>"
            >

                <span>
                    <i class="<?= htmlspecialchars($m['icono'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></i>
                    <?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </span>

                <?php if (!$existe): ?>

                    <button class="agregar">Agregar</button>

                <?php elseif ($habilitado): ?>

                    <button class="deshabilitar">Deshabilitar</button>

                <?php else: ?>

                    <button class="habilitar">Habilitar</button>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        <?php if (empty($modulos_disponibles)): ?>
            <p>No hay módulos disponibles en el catálogo maestro.</p>
        <?php endif; ?>

    </div>
</div>

<div id="notificacion" class="notify-box" style="display:none;">
    <i class="fas fa-info-circle"></i>
    <span id="msg-text"></span>
</div>

<script>
(function(){

const lista = document.getElementById("lista_modulos");

const baseUrl = "/negocioencontrol/negocios/modulos/modulos_adicionales.php";

// ----------------------------------------------
// NOTIFICACIONES
// ----------------------------------------------

function notificar(msg, tipo = "ok", callback = null) {

    const box = document.getElementById("notificacion");
    const msgText = document.getElementById("msg-text");
    const icon = box.querySelector("i");

    msgText.textContent = msg;
    box.classList.remove("error");

    if (tipo === "error") {
        box.classList.add("error");
        icon.className = "fas fa-times-circle";
    } else {
        icon.className = "fas fa-check-circle";
    }

    box.style.display = "flex";

    void box.offsetWidth;

    box.classList.add("show-msg");

    setTimeout(() => {

        box.classList.remove("show-msg");

        setTimeout(() => {
            box.style.display = "none";
        }, 300);

        if (callback) {
            setTimeout(callback, 300);
        }

    }, 2500);
}

// ----------------------------------------------
// AGREGAR / HABILITAR / DESHABILITAR
// ----------------------------------------------

lista.addEventListener("click", e => {

    const btn = e.target.closest("button");

    if (!btn) return;

    const box = btn.closest(".modulo");

    if (!box) return;

    const modulo = box.dataset.modulo;

    if (btn.classList.contains("agregar")) {
        enviar("agregar", { modulo });
    }

    if (btn.classList.contains("habilitar")) {
        enviar("habilitar", { modulo });
    }

    if (btn.classList.contains("deshabilitar")) {
        enviar("deshabilitar", { modulo });
    }

});

// ----------------------------------------------
// PETICIONES AJAX
// ----------------------------------------------

function enviar(accion, data) {

    const fd = new FormData();

    fd.append("accion", accion);

    for (const k in data) {

        if (Array.isArray(data[k])) {

            data[k].forEach(v => {
                fd.append(k + "[]", v);
            });

        } else {

            fd.append(k, data[k]);

        }
    }

    fetch(baseUrl, {
        method: "POST",
        body: fd
    })

    .then(async r => {

        const resp = await r.text();

        if (!r.ok || resp.trim() !== "ok") {
            throw new Error(resp);
        }

        return resp;
    })

    .then(() => {

        let mensaje = "Operación realizada correctamente";

        if (accion === "agregar") {
            mensaje = `Módulo ${data.modulo} agregado`;
        }

        if (accion === "habilitar") {
            mensaje = `Módulo ${data.modulo} habilitado`;
        }

        if (accion === "deshabilitar") {
            mensaje = `Módulo ${data.modulo} deshabilitado`;
        }

        if (accion === "orden") {
            mensaje = "Orden de módulos guardado";
        }

        notificar(mensaje, "ok", () => location.reload());

    })

    .catch(err => {

        console.error(err);

        notificar(
            err.message || "Error en la petición",
            "error"
        );

    });
}

// ----------------------------------------------
// DRAG & DROP
// ----------------------------------------------

let dragItem = null;

function handleDragStart() {
    dragItem = this;
    this.classList.add("dragging");
}

function handleDragEnd() {
    this.classList.remove("dragging");
    dragItem = null;
}

document.querySelectorAll(".modulo").forEach(el => {
    el.addEventListener("dragstart", handleDragStart);
    el.addEventListener("dragend", handleDragEnd);
});

lista.addEventListener("dragover", e => {

    e.preventDefault();

    const after = [...lista.querySelectorAll(".modulo:not(.dragging)")].find(item => {
        return e.clientY <= item.offsetTop + item.offsetHeight / 2;
    });

    if (after && dragItem) {
        lista.insertBefore(dragItem, after);
    } else if (dragItem) {
        lista.appendChild(dragItem);
    }
});

lista.addEventListener("drop", () => {

    const orden = [...lista.querySelectorAll(".modulo")]
        .map(el => el.dataset.modulo);

    enviar("orden", { orden });

});

})();
</script>
