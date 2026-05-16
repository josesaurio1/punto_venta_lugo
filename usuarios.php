<?php require_once 'verificar_sesion.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Usuarios</title>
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


<!-- CONTENIDO -->
<h2>Gestión de Usuarios</h2>

<div class="opciones-usuarios">

    <button class="btn-menu" onclick="window.location.href='agregar_usuario.php'">
        Agregar Usuario
    </button>

    <button class="btn-menu" onclick="window.location.href='editar_usuario.php'">
        Editar Usuario
    </button>

    <button class="btn-menu" onclick="window.location.href='eliminar_usuario.php'">
        Eliminar Usuario
    </button>

    <button class="btn-menu" onclick="window.location.href='buscar_usuario.php'">
        Buscar Usuario
    </button>

    <button class="btn-menu btn-rosa" onclick="window.location.href='menu_principal.php'">
        Volver al Menú
    </button>

</div>

</body>
</html>