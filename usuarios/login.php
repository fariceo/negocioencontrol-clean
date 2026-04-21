<?php
session_start();
include "../core/conexion.php"; 

if (
    isset($_SESSION['id_usuario']) &&
    isset($_SESSION['id_negocio']) &&
    isset($_SESSION['nombre_bd_negocio'])
) {
    header("Location: ../negocios/index.php");
    exit;
}

$db = new Conexion();
$conexionCentral = $db->central();
$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $contraseña = $_POST['contraseña'] ?? '';

    if (!empty($correo) && !empty($contraseña)) {

        $stmt = $conexionCentral->prepare("
            SELECT u.id_usuario, u.password, u.id_negocio, n.nombre_bd
            FROM usuarios_central u
            INNER JOIN negocios n ON u.id_negocio = n.id_negocio
            WHERE u.correo = ? AND u.estado = 'activo'
            LIMIT 1
        ");

        if ($stmt) {
            $stmt->bind_param("s", $correo);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();

                if (password_verify($contraseña, $row['password'])) {

                    session_regenerate_id(true);

                    $_SESSION['id_usuario'] = $row['id_usuario'];
                    $_SESSION['id_negocio'] = $row['id_negocio'];
                    $_SESSION['nombre_bd_negocio'] = $row['nombre_bd'];
                    $_SESSION['usuario'] = $correo;

                    header("Location: ../negocios/index.php");
                    exit;

                } else {
                    $mensaje = "Contraseña incorrecta.";
                }
            } else {
                $mensaje = "Usuario no encontrado o inactivo.";
            }

            $stmt->close();
        } else {
            $mensaje = "Error al preparar la consulta.";
        }

    } else {
        $mensaje = "Completa todos los campos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Negocio en Control</title>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 30px 15px;
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.login-box {
    width: 100%;
    max-width: 400px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    padding: 30px 25px;
}

h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #0f172a;
}

input, button {
    width: 100%;
    padding: 12px 14px;
    margin: 10px 0;
    box-sizing: border-box;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #22c55e;
    box-shadow: 0 0 0 3px rgba(34,197,94,0.15);
}

button {
    background: linear-gradient(135deg, #16a34a, #22c55e);
    color: #fff;
    border: none;
    cursor: pointer;
    font-weight: bold;
    transition: 0.2s ease;
}

button:hover {
    transform: translateY(-1px);
}

.mensaje {
    text-align: center;
    color: red;
    margin-bottom: 15px;
    font-size: 14px;
}

.password-container {
    position: relative;
    width: 100%;
}

.toggle-pass {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 18px;
    user-select: none;
    color: #64748b;
}

p {
    text-align: center;
    margin-top: 15px;
}

a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}
</style>
</head>

<body>

<div class="login-box">
    <h2>Login - Negocio en Control</h2>

    <?php if (!empty($mensaje)): ?>
        <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <input type="email" name="correo" placeholder="Correo electrónico" required>

        <!-- PASSWORD CON TOGGLE -->
        <div class="password-container">
            <input type="password" id="password" name="contraseña" placeholder="Contraseña" required>
            <span class="toggle-pass" onclick="togglePassword()">👁️</span>
        </div>

        <button type="submit">Ingresar</button>
    </form>

    <p><a href="registro_usuario.php">Registrar nuevo usuario</a></p>
</div>

<script>
function togglePassword() {
    const pass = document.getElementById("password");
    const icon = document.querySelector(".toggle-pass");

    if (pass.type === "password") {
        pass.type = "text";
        icon.textContent = "🙈";
    } else {
        pass.type = "password";
        icon.textContent = "👁️";
    }
}
</script>

</body>
</htm