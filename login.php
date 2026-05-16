<?php
session_start();

include 'Connection.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

$usuario = $_POST['usuario'];
$password = $_POST['password'];

// Inicializar variables de sesión
if (!isset($_SESSION['intentos'])) {
    $_SESSION['intentos'] = 0;
}
if (!isset($_SESSION['bloqueado_hasta'])) {
    $_SESSION['bloqueado_hasta'] = 0;
}

// Verificar si está bloqueado
if (time() < $_SESSION['bloqueado_hasta']) {
    $restante = $_SESSION['bloqueado_hasta'] - time();
    $_SESSION['bloqueo_activo'] = $restante;
    header("Location: index.php");
    exit();
}

// Conectar a la BD
$conexion = new Connection();
$db = $conexion->connect();

// Buscar por nombre de usuario
$sql = "SELECT * FROM usuarios WHERE Nombre_usuario = :usuario AND Password = :password";
$stmt = $db->prepare($sql);
$stmt->bindParam(':usuario', $usuario);
$stmt->bindParam(':password', $password);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Guardar datos en sesión
    $_SESSION['Id_usuario'] = $user['Id_usuario'];
    $_SESSION['usuario'] = $user['Nombre_usuario'];
    $_SESSION['Cargo'] = $user['Cargo'];
    $_SESSION['intentos'] = 0;
    $_SESSION['bloqueo_activo'] = 0;
    
    // Redirigir
    header("Location: menu_principal.php");
    exit();
} else {
    $_SESSION['intentos']++;

    if ($_SESSION['intentos'] >= 3) {
        $_SESSION['bloqueado_hasta'] = time() + 30;
        $_SESSION['bloqueo_activo'] = 30;
        $_SESSION['intentos'] = 0;
    } else {
        $restantes = 3 - $_SESSION['intentos'];
        $_SESSION['error'] = "Usuario o contraseña incorrectos. Intentos restantes: $restantes.";
    }

    header("Location: index.php");
    exit();
}
?>