<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

$conn = new Connection();
$conexion = $conn->connect();

$productoExiste = false;
$mensaje = "";
$idIngresado = "";

// PASO 1: Verificar solo el ID
if (isset($_GET["verificar_id"])) {
    $idIngresado = $_GET["verificar_id"];

    $stmt = $conexion->prepare("SELECT * FROM productos WHERE Id_producto = :id");
    $stmt->execute([":id" => $idIngresado]);
    $productoExiste = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($productoExiste) {
        $mensaje = "⚠️ El ID $idIngresado ya existe. Intenta con otro.";
    } else {
        $mensaje = "✅ El ID $idIngresado está disponible.";
    }
}

// PASO 2: Guardar producto ya verificado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["Id_producto"];
    $nombre = $_POST["Nombre_producto"];
    $precio = $_POST["Precio"];
    $stock = $_POST["Stock"];
    $peso = $_POST["Peso_gramos"];
    $modelo = $_POST["Modelo"];

    try {
        $sql = "INSERT INTO productos (Id_producto, Nombre_producto, Precio, Stock, Peso_gramos, Modelo)
                VALUES (:id, :nombre, :precio, :stock, :peso, :modelo)";
        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ":id" => $id,
            ":nombre" => $nombre,
            ":precio" => $precio,
            ":stock" => $stock,
            ":peso" => $peso,
            ":modelo" => $modelo
        ]);

        $mensaje = "✅ Producto agregado correctamente con ID: $id";
        $idIngresado = ""; // Limpiar ID después de guardar
        
        // Redirigir después de 2 segundos
        echo "<script>
            setTimeout(function() {
                window.location.href = 'productos.php';
            }, 2000);
        </script>";

    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            $mensaje = "⚠️ El ID ya existe, intenta otro.";
        } else {
            $mensaje = "❌ Error inesperado: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Producto</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="body-productos">
    <div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header class="header-productos"><h2>Agregar Producto</h2></header>

<div class="card-productos">

    <!-- MENSAJE -->
    <?php if (!empty($mensaje)): ?>
        <div class="mensaje-productos" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; text-align: center; 
            background: <?php echo strpos($mensaje, '✅') !== false ? '#d4edda' : (strpos($mensaje, '⚠️') !== false ? '#fff3cd' : '#f8d7da'); ?>; 
            color: <?php echo strpos($mensaje, '✅') !== false ? '#155724' : (strpos($mensaje, '⚠️') !== false ? '#856404' : '#721c24'); ?>; 
            border: 1px solid <?php echo strpos($mensaje, '✅') !== false ? '#c3e6cb' : (strpos($mensaje, '⚠️') !== false ? '#ffeeba' : '#f5c6cb'); ?>;">
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <!-- FORMULARIO VERIFICAR ID (SIEMPRE QUE EL ID NO SEA VÁLIDO) -->
    <?php if (!isset($_GET["verificar_id"]) || $productoExiste): ?>
        <form class="form-productos" method="GET">
            <label>ID del Producto (Manual o Código de Barras)</label>
            <input type="text" 
                   name="verificar_id"
                   placeholder="Ingrese o escanee el ID del producto"
                   autofocus
                   required>
            <small class="hint-productos">Puede usar el lector de código de barras</small>
            
            <div class="buttons-productos">
                <button class="btn-azul-productos" type="submit">Verificar ID</button>
                <button class="btn-rosa-productos" type="button" onclick="window.location.href='productos.php'">Regresar</button>
            </div>
        </form>
    <?php endif; ?>

    <!-- FORMULARIO COMPLETO SOLO SI EL ID ESTÁ DISPONIBLE -->
    <?php if (isset($_GET["verificar_id"]) && !$productoExiste && empty($_POST)): ?>
        <form class="form-productos" method="POST">

            <label>ID del Producto</label>
            <input type="text" 
                   name="Id_producto"
                   value="<?= htmlspecialchars($idIngresado) ?>"
                   readonly
                   class="input-readonly">

            <label>Nombre del Producto</label>
            <input type="text" name="Nombre_producto" placeholder="Nombre del producto" required autofocus>

            <label>Precio</label>
            <input type="number" name="Precio" step="0.01" placeholder="0.00" required>

            <div class="row-productos">
                <div>
                    <label>Stock</label>
                    <input type="number" name="Stock" placeholder="Cantidad" required>
                </div>
                <div>
                    <label>Peso (gramos)</label>
                    <input type="number" name="Peso_gramos" placeholder="Peso en gramos" required>
                </div>
                <div>
                    <label>Modelo</label>
                    <input type="text" name="Modelo" placeholder="Modelo del producto" required>
                </div>
            </div>

            <div class="buttons-productos">
                <button class="btn-azul-productos" type="submit">Guardar Producto</button>
                <button class="btn-rosa-productos" type="button" onclick="window.location.href='agregar_producto.php'">Cancelar</button>
            </div>
        </form>
    <?php endif; ?>

</div>

</body>
</html>