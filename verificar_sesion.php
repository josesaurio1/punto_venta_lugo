<?php
// verificar_sesion.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si hay sesión activa
if (!isset($_SESSION['usuario']) || !isset($_SESSION['Id_usuario'])) {
    // Limpiar cualquier sesión corrupta
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// Verificar tiempo de inactividad (opcional - 30 minutos)
if (isset($_SESSION['ultimo_acceso'])) {
    $tiempo_inactivo = time() - $_SESSION['ultimo_acceso'];
    if ($tiempo_inactivo > 1800) { // 30 minutos = 1800 segundos
        session_unset();
        session_destroy();
        header("Location: index.php?sesion=expirada");
        exit();
    }
}

// Actualizar tiempo de último acceso
$_SESSION['ultimo_acceso'] = time();
?>