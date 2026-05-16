<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

$con = new Connection();
$db = $con->connect();

$usuario = null;
$mensaje = "";

// Buscar usuario con GET
if (isset($_GET["id"])) {
    $id = $_GET["id"];

    $stmt = $db->prepare("SELECT * FROM usuarios WHERE Id_usuario = :id");
    $stmt->execute([":id" => $id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        $mensaje = " No existe ningún usuario con el ID  $id.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Buscar Usuario</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header>
    <h1>Buscar Usuario</h1>
</header>

<div class="login-contenedor">

    <!-- Mensaje si el ID no existe -->
    <?php if (!empty($mensaje)): ?>
        <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <!-- Formulario de búsqueda -->
    <form method="GET">
        <input type="number" name="id" placeholder="Ingrese ID del usuario" required>
        <button type="submit">Buscar</button>
    </form>

    <!-- Tabla con los datos si se encontró -->
    <?php if ($usuario): ?>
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
    <?php endif; ?>

    <button class="salir" onclick="location.href='usuarios.php'" style="margin-top:18px;">
        Regresar
    </button>

</div>

</body>
</html>
