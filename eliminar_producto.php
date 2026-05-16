<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

// Crear instancia de conexión
$conn = new Connection();
$conexion = $conn->connect();

$mensaje = "";
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
$productos = [];

// ELIMINAR PRODUCTO (cuando se envía el formulario de confirmación)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_eliminar = isset($_POST['id']) ? $_POST['id'] : null;

    if ($id_eliminar) {
        try {
            // Buscar el producto por ID
            $sql_buscar = "SELECT Id_producto, Nombre_producto FROM productos WHERE Id_producto = :id";
            $stmt = $conexion->prepare($sql_buscar);
            $stmt->bindParam(':id', $id_eliminar, PDO::PARAM_STR);
            $stmt->execute();
            
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($producto) {
                // Eliminar el registro de la base de datos
                $sql_eliminar = "DELETE FROM productos WHERE Id_producto = :id";
                $stmt_eliminar = $conexion->prepare($sql_eliminar);
                $stmt_eliminar->bindParam(':id', $producto['Id_producto'], PDO::PARAM_STR);
                
                if ($stmt_eliminar->execute()) {
                    $mensaje = "✅ Producto \"" . $producto['Nombre_producto'] . "\" eliminado exitosamente";
                    
                    // Redirigir después de 2 segundos
                    echo "<script>
                        setTimeout(function() {
                            window.location.href = 'productos.php';
                        }, 2000);
                    </script>";
                } else {
                    $mensaje = "❌ Error al eliminar el producto";
                }
            } else {
                $mensaje = "⚠️ Producto no encontrado con ID: $id_eliminar";
            }
            
        } catch (Exception $e) {
            $mensaje = "❌ Error: " . $e->getMessage();
        }
    }
}

// Si hay búsqueda o se quiere ver todos
if (!empty($busqueda) || isset($_GET['ver_todos'])) {
    if (!empty($busqueda)) {
        $sql = "SELECT * FROM productos 
                WHERE Id_producto LIKE :busqueda 
                OR Nombre_producto LIKE :busqueda 
                OR Modelo LIKE :busqueda 
                ORDER BY Id_producto DESC";
        $stmt = $conexion->prepare($sql);
        $busqueda_like = "%" . $busqueda . "%";
        $stmt->bindParam(':busqueda', $busqueda_like, PDO::PARAM_STR);
    } else {
        $sql = "SELECT * FROM productos ORDER BY Id_producto DESC";
        $stmt = $conexion->prepare($sql);
    }
    
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar Producto</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="body-eliminar">
    <div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header class="header-eliminar"><h2>Eliminar Producto</h2></header>

<div class="card-eliminar">
    
    <!-- MENSAJE -->
    <?php if (!empty($mensaje)): ?>
        <div class="mensaje-eliminar" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; text-align: center; 
            background: <?php echo strpos($mensaje, '✅') !== false ? '#d4edda' : (strpos($mensaje, '⚠️') !== false ? '#fff3cd' : '#f8d7da'); ?>; 
            color: <?php echo strpos($mensaje, '✅') !== false ? '#155724' : (strpos($mensaje, '⚠️') !== false ? '#856404' : '#721c24'); ?>; 
            border: 1px solid <?php echo strpos($mensaje, '✅') !== false ? '#c3e6cb' : (strpos($mensaje, '⚠️') !== false ? '#ffeeba' : '#f5c6cb'); ?>;">
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <!-- BUSCADOR -->
    <form class="form-eliminar" action="eliminar_producto.php" method="GET">
        <label>ID o Nombre del Producto a Eliminar</label>
        <input 
            type="text" 
            name="busqueda" 
            placeholder="Ingrese ID, nombre o escanee código de barras"
            value=""
            autofocus
        >
        
        <div class="buttons-eliminar">
            <button class="btn-azul-eliminar" type="submit">Buscar</button>
            <button class="btn-morado-eliminar" type="button" onclick="window.location.href='eliminar_producto.php?ver_todos=1'">Ver Todos</button>
            <button class="btn-rosa-eliminar" type="button" onclick="window.location.href='productos.php'">Regresar</button>
        </div>
    </form>

    <!-- RESULTADOS -->
    <?php if (!empty($busqueda) || isset($_GET['ver_todos'])): ?>
    <div class="resultados-eliminar">
        <?php if (!empty($busqueda)): ?>
            <h3>Resultados para: "<?php echo htmlspecialchars($busqueda); ?>"</h3>
        <?php else: ?>
            <h3>Todos los productos</h3>
        <?php endif; ?>
        
        <p class="contador-eliminar">Se encontraron <?php echo count($productos); ?> producto(s)</p>
        
        <?php if (count($productos) > 0): ?>
            <div class="tabla-container-eliminar">
                <table class="tabla-eliminar">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Peso (g)</th>
                            <th>Modelo</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($producto['Id_producto']); ?></td>
                            <td><strong><?php echo htmlspecialchars($producto['Nombre_producto']); ?></strong></td>
                            <td>$<?php echo number_format($producto['Precio'], 2); ?></td>
                            <td><?php echo htmlspecialchars($producto['Stock']); ?></td>
                            <td><?php echo htmlspecialchars($producto['Peso_gramos']); ?>g</td>
                            <td><?php echo htmlspecialchars($producto['Modelo']); ?></td>
                            <td>
                                <button 
                                    class="btn-eliminar-tabla" 
                                    onclick="confirmarEliminar('<?php echo htmlspecialchars($producto['Id_producto']); ?>', '<?php echo htmlspecialchars($producto['Nombre_producto']); ?>')">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="sin-resultados-eliminar">
                <p>😕 No se encontraron productos</p>
                <button class="btn-morado-eliminar" onclick="window.location.href='eliminar_producto.php?ver_todos=1'">
                    Ver todos los productos
                </button>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Formulario oculto para eliminar -->
<form id="formEliminar" method="POST" style="display: none;">
    <input type="hidden" name="id" id="idEliminar">
</form>

<script>
function confirmarEliminar(id, nombre) {
    if (confirm('¿Estás seguro de eliminar el producto "' + nombre + '"?\n\nEsta acción no se puede deshacer.')) {
        document.getElementById('idEliminar').value = id;
        document.getElementById('formEliminar').submit();
    }
}
</script>

</body>
</html>