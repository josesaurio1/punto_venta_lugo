<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

$con = new Connection();
$db = $con->connect();

$usuario = null;

// Buscar usuario
if (isset($_GET["id"])) {
    $id = $_GET["id"];

    $stmt = $db->prepare("SELECT * FROM usuarios WHERE Id_usuario = :id");
    $stmt->execute([":id" => $id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        $mensaje = " No existe ningún usuario con el ID $id.";
    }
}


// Actualizar usuario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["Id_usuario"];
    $nombre = $_POST["Nombre_usuario"];
    $password = $_POST["Password"];
    $cargo = $_POST["Cargo"];

    $stmt = $db->prepare("UPDATE usuarios SET Nombre_usuario=:nombre, Password=:password, Cargo=:cargo WHERE Id_usuario=:id");
    $stmt->execute([
        ":id" => $id,
        ":nombre" => $nombre,
        ":password" => $password,
        ":cargo" => $cargo
    ]);

    $mensaje = "Usuario actualizado.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Usuario</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>
<div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header><h1>Editar Usuario</h1></header>

<div class="login-contenedor">

    <form method="GET">
        <input type="number" name="id" placeholder="ID para buscar" required>
        <button type="submit">Buscar</button>
    </form>

    <?php if ($usuario): ?>
        <hr><h3>Editar Datos:</h3>

        <form method="POST">
            <input type="number" name="Id_usuario" value="<?= $usuario['Id_usuario'] ?>" readonly>
            <input type="text" name="Nombre_usuario" value="<?= $usuario['Nombre_usuario'] ?>" required>
            <input type="text" name="Password" value="<?= $usuario['Password'] ?>" required>
            <input type="text" name="Cargo" value="<?= $usuario['Cargo'] ?>" required>
            <button type="submit">Actualizar</button>
        </form>
    <?php endif; ?>

    <?php if (!empty($mensaje)) echo "<p>$mensaje</p>"; ?>

    <button class="salir" onclick="location.href='usuarios.php'">Regresar</button>
</div>

</body>
</html>

