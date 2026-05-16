<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

$con = new Connection();
$db = $con->connect();

$usuarioExiste = false;
$mensaje = "";
$idIngresado = "";

// PASO 1: Validar solo el ID
if (isset($_GET["verificar_id"])) {
    $idIngresado = $_GET["verificar_id"];

    $stmt = $db->prepare("SELECT * FROM usuarios WHERE Id_usuario = :id");
    $stmt->execute([":id" => $idIngresado]);
    $usuarioExiste = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuarioExiste) {
        $mensaje = " El ID $idIngresado ya existe. Intenta con otro.";
        // IMPORTANTE: Aquí NO avanza al siguiente formulario
    } else {
        $mensaje = " El ID $idIngresado está disponible.";
    }
}

// PASO 2: Guardar usuario ya verificado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["Id_usuario"];
    $nombre = $_POST["Nombre_usuario"];
    $password = $_POST["Password"];
    $cargo = $_POST["Cargo"];

    try {
        $sql = "INSERT INTO usuarios (Id_usuario, Nombre_usuario, Password, Cargo)
                VALUES (:id, :nombre, :password, :cargo)";
        $stmt = $db->prepare($sql);

        $stmt->execute([
            ":id" => $id,
            ":nombre" => $nombre,
            ":password" => $password,
            ":cargo" => $cargo
        ]);

        $mensaje = "Usuario agregado correctamente.";
        $idIngresado = ""; // Limpiar ID después de guardar

    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            $mensaje = " El ID ya existe, intenta otro.";
        } else {
            $mensaje = " Error inesperado: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agregar Usuario</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>
<div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header><h1>Agregar Usuario</h1></header>

<div class="login-contenedor">

    <!-- MENSAJE -->
    <?php if (!empty($mensaje)) echo "<p>$mensaje</p>"; ?>

    <!-- FORMULARIO VERIFICAR ID (SIEMPRE QUE EL ID NO SEA VÁLIDO) -->
    <?php if (!isset($_GET["verificar_id"]) || $usuarioExiste): ?>
        <form method="GET">
            <input type="number" name="verificar_id"
                   placeholder="Ingrese ID del Usuario"
                   required>
            <button type="submit">Verificar ID</button>
        </form>
    <?php endif; ?>

    <!-- FORMULARIO COMPLETO SOLO SI EL ID ESTÁ DISPONIBLE -->
    <?php if (isset($_GET["verificar_id"]) && !$usuarioExiste && empty($_POST)): ?>
        <form method="POST">

            <input type="number" name="Id_usuario"
                   value="<?= $idIngresado ?>"
                   readonly>

            <input type="text" name="Nombre_usuario"
                   placeholder="Nombre" required>

            <input type="password" name="Password"
                   placeholder="Contraseña" required>

            <!-- SELECT de cargo -->
            <select name="Cargo" required
            style="width:90%; padding:12px; margin:10px 0; border-radius:12px; border:1px solid #ccc;">
                <option value="">Seleccione cargo</option>
                <option value="Empleado">Empleado</option>
                <option value="Administrador">Administrador</option>
            </select>

            <button type="submit">Guardar Usuario</button>
        </form>
    <?php endif; ?>

    <button class="salir" onclick="location.href='usuarios.php'">Regresar</button>

</div>

</body>
</html>



