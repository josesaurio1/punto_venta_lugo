<?php require_once 'verificar_sesion.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Productos</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>

<div class="taller-header">
    <img src="imagenes/lugo.jpg">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<h2>Gestión de Productos</h2>

<div class="contenedor">

<button class="btn-menu" onclick="location.href='agregar_producto.php'">Agregar Producto</button>
<button class="btn-menu" onclick="location.href='editar_producto.php'">Editar Producto</button>
<button class="btn-menu" onclick="location.href='eliminar_producto.php'">Eliminar Producto</button>
<button class="btn-menu" onclick="location.href='buscar_producto.php'">Buscar Producto</button>
<button class="btn-menu btn-rosa" onclick="location.href='menu_principal.php'">Volver al menú</button>

</div>

</body>
</html>
