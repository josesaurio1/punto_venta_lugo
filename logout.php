<?php
session_start();

// Limpiar específicamente el carrito
unset($_SESSION['carrito']);

// Limpiar todas las variables de sesión
$_SESSION = array();

// Limpiar la cookie de sesión si existe
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destruir la sesión completamente
session_destroy();

// Redirigir al login
header("Location: index.php");
exit();
?>