<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

$con = new Connection();
$db = $con->connect();

$usuario = null;
$mensaje = "";
$confirmar = false;
$id_confirm = null;

// Buscar usuario (vía GET ?id=)
if (isset($_GET["id"])) {
    $id = $_GET["id"];

    $stmt = $db->prepare("SELECT * FROM usuarios WHERE Id_usuario = :id");
    $stmt->execute([":id" => $id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        $mensaje = " No existe ningún usuario con el ID $id.";
    }
}

// Si se solicita confirmación final para eliminar (POST)
if (isset($_POST["confirmar_eliminar"])) {
    $id = $_POST["id_eliminar"];

    $stmt = $db->prepare("DELETE FROM usuarios WHERE Id_usuario = :id");
    $stmt->execute([":id" => $id]);

    $mensaje = " Usuario eliminado correctamente.";
    $usuario = null;
}

// Si se presionó el botón "Eliminar" para activar la confirmación (POST)
if (isset($_POST["quiero_confirmacion"])) {
    $confirmar = true;
    $id_confirm = $_POST["id_confirm"];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Eliminar Usuario</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>

<header>
    <h1>Eliminar Usuario</h1>
</header>

<div class="login-contenedor">

    <!-- Mensaje general -->
    <?php if (!empty($mensaje)): ?>
        <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <!-- Buscar usuario -->
    <form method="GET" style="margin-bottom:15px;">
        <input type="number" name="id" placeholder="Ingrese ID del usuario" required>
        <button type="submit">Buscar Usuario</button>
    </form>

    <!-- Datos del usuario encontrado (antes de pedir confirmación) -->
    <?php if ($usuario && !$confirmar): ?>
        <h3>Datos del Usuario:</h3>

        <table>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Contraseña</th>
                <th>Cargo</th>
            </tr>
            <tr>
                <td><?= htmlspecialchars($usuario["Id_usuario"], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($usuario["Nombre_usuario"], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($usuario["Password"], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($usuario["Cargo"], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </table>

        <!-- Botón que activa la confirmación -->
        <form method="POST" style="margin-top:12px;">
            <input type="hidden" name="id_confirm" value="<?= htmlspecialchars($usuario['Id_usuario'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" name="quiero_confirmacion" class="salir" style="background:#ff6b6b;">
                Eliminar Usuario
            </button>
        </form>
    <?php endif; ?>

    <!-- Confirmación bonita -->
    <?php if ($confirmar): ?>
        <h3> Confirmación requerida</h3>
        <p>¿Estás seguro de que deseas eliminar al usuario con ID <b><?= htmlspecialchars($id_confirm, ENT_QUOTES, 'UTF-8') ?></b>?</p>

        <form method="POST" style="margin-top:20px;">
            <input type="hidden" name="id_eliminar" value="<?= htmlspecialchars($id_confirm, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" name="confirmar_eliminar" 
                    class="salir" 
                    style="background:#d9534f; width:90%;">
                Sí, eliminar definitivamente
            </button>
        </form>

        <button onclick="location.href='eliminar_usuario.php'" 
                style="margin-top:10px; background:#a4d8f0; width:90%;">
            Cancelar
        </button>
    <?php endif; ?>

    <button class="salir" onclick="location.href='usuarios.php'" style="margin-top:18px;">Regresar</button>
</div>

</body>
</html>