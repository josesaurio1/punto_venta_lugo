<?php
require_once 'verificar_sesion.php';
include 'Connection.php';

// ====== CONTROL DE SESIÓN PARA REPORTES ======
if (isset($_GET['cerrar_verificacion'])) {
    unset($_SESSION['usuario_reportes_verificado']);
    unset($_SESSION['cargo_reportes']);
    unset($_SESSION['id_usuario_reportes']);
    unset($_SESSION['nombre_usuario_reportes']);

    header("Location: reportes.php");
    exit();
}

$conexion = new Connection();
$db = $conexion->connect();

$mensaje = "";
$tipo_mensaje = "";
$verificado = false;
$cargo_verificado = "";

// ====== VERIFICAR USUARIO ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verificar_usuario'])) {
    $usuario = $_POST['usuario_verificacion'];
    $password = $_POST['password_verificacion'];

    $sql = "SELECT * FROM usuarios WHERE Nombre_usuario = :usuario AND Password = :pass";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':usuario', $usuario);
    $stmt->bindParam(':pass', $password);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $u = $stmt->fetch(PDO::FETCH_ASSOC);

        $_SESSION['usuario_reportes_verificado'] = true;
        $_SESSION['cargo_reportes'] = $u['Cargo'];
        $_SESSION['id_usuario_reportes'] = $u['Id_usuario'];
        $_SESSION['nombre_usuario_reportes'] = $u['Nombre_usuario'];

        $verificado = true;
        $cargo_verificado = $u['Cargo'];
    } else {
        $mensaje = "Credenciales inválidas. Intente nuevamente.";
        $tipo_mensaje = "error";
    }
}

// Si ya venía verificado en la sesión
if (isset($_SESSION['usuario_reportes_verificado']) && $_SESSION['usuario_reportes_verificado']) {
    $verificado = true;
    $cargo_verificado = $_SESSION['cargo_reportes'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>

<!-- HEADER -->
<div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header>
    <h2>Reportes / Corte de Caja</h2>
    <p class="bienvenida">Sesión actual: <?php echo $_SESSION['usuario']; ?></p>
</header>

<?php if ($mensaje): ?>
<div class="mensaje <?php echo $tipo_mensaje; ?>">
    <?php echo $mensaje; ?>
</div>
<?php endif; ?>

<!-- =============== SI NO ESTÁ VERIFICADO =============== -->
<?php if (!$verificado): ?>

<div class="contenedor">
    <h3>🔐 Verificación de Acceso</h3>

    <form method="POST">
        <label>Usuario:</label>
        <input type="text" name="usuario_verificacion" required>

        <label>Contraseña:</label>
        <input type="password" name="password_verificacion" required>

        <button type="submit" name="verificar_usuario" class="btn-menu">Verificar</button>

        <button type="button" class="btn-menu btn-rosa" onclick="location.href='menu_principal.php'">
            Cancelar
        </button>
    </form>
</div>

<!-- =============== SI ESTÁ VERIFICADO =============== -->
<?php else: ?>

<div class="contenedor">
    <p class="info-usuario">
        Acceso verificado como:<br>
        <strong><?php echo $_SESSION['nombre_usuario_reportes']; ?></strong>
        (<?php echo $cargo_verificado; ?>)
    </p>

    <?php if ($cargo_verificado === "Administrador"): ?>
    <button class="btn-menu" onclick="location.href='generar_reporte.php'">
        Generar Reporte de Ventas
    </button>
    <?php endif; ?>

    <button class="btn-menu" onclick="location.href='ver_cortes.php'">
        Ver Cortes de Caja
    </button>

    <button class="btn-menu btn-rosa" onclick="location.href='reportes.php?cerrar_verificacion=1'">
        Cambiar Usuario
    </button>

    <button class="btn-menu" onclick="location.href='menu_principal.php'">
        ← Volver al Menú
    </button>
</div>

<?php endif; ?>

</body>
</html>
