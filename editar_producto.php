<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

// Crear instancia de conexión
$conn = new Connection();
$conexion = $conn->connect();

$mensaje = "";
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
$producto = null;
$productos_lista = [];

// ACTUALIZAR PRODUCTO (cuando se envía el formulario de edición)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? $_POST['id'] : null;
    $nombre = isset($_POST['nombre']) ? $_POST['nombre'] : null;
    $precio = isset($_POST['precio']) ? $_POST['precio'] : null;
    $stock = isset($_POST['stock']) ? $_POST['stock'] : null;
    $peso = isset($_POST['peso']) ? $_POST['peso'] : null;
    $modelo = isset($_POST['modelo']) ? $_POST['modelo'] : null;

    if (!$id || !$nombre || !$precio || !$stock || !$peso || !$modelo) {
        $mensaje = "⚠️ Error: Faltan datos obligatorios";
    } else {
        try {
            $sql = "UPDATE productos 
                    SET Nombre_producto = :nombre, 
                        Precio = :precio, 
                        Stock = :stock, 
                        Peso_gramos = :peso, 
                        Modelo = :modelo
                    WHERE Id_producto = :id";
            
            $stmt = $conexion->prepare($sql);
            $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
            $stmt->bindParam(':precio', $precio, PDO::PARAM_STR);
            $stmt->bindParam(':stock', $stock, PDO::PARAM_INT);
            $stmt->bindParam(':peso', $peso, PDO::PARAM_INT);
            $stmt->bindParam(':modelo', $modelo, PDO::PARAM_STR);
            $stmt->bindParam(':id', $id, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                $mensaje = "✅ Producto actualizado exitosamente";
                
                // Redirigir después de 2 segundos
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'productos.php';
                    }, 2000);
                </script>";
            } else {
                $mensaje = "❌ Error al actualizar el producto";
            }
        } catch (PDOException $e) {
            $mensaje = "❌ Error en la base de datos: " . $e->getMessage();
        }
    }
}

// Si se seleccionó un ID específico para editar
$id_editar = isset($_GET['id']) ? $_GET['id'] : null;

if ($id_editar) {
    // Cargar el producto para editar
    try {
        $sql = "SELECT * FROM productos WHERE Id_producto = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id', $id_editar);
        $stmt->execute();
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$producto) {
            $mensaje = "⚠️ Producto no encontrado";
        }
    } catch (PDOException $e) {
        $mensaje = "❌ Error: " . $e->getMessage();
    }
} elseif (!empty($busqueda) || isset($_GET['ver_todos'])) {
    // Mostrar lista de productos
    try {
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
        $productos_lista = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $mensaje = "❌ Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="body-editar">
    <div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<header class="header-editar"><h2>Editar Producto</h2></header>

<div class="card-editar">
    
    <!-- MENSAJE -->
    <?php if (!empty($mensaje)): ?>
        <div class="mensaje-editar" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; text-align: center; 
            background: <?php echo strpos($mensaje, '✅') !== false ? '#d4edda' : (strpos($mensaje, '⚠️') !== false ? '#fff3cd' : '#f8d7da'); ?>; 
            color: <?php echo strpos($mensaje, '✅') !== false ? '#155724' : (strpos($mensaje, '⚠️') !== false ? '#856404' : '#721c24'); ?>; 
            border: 1px solid <?php echo strpos($mensaje, '✅') !== false ? '#c3e6cb' : (strpos($mensaje, '⚠️') !== false ? '#ffeeba' : '#f5c6cb'); ?>;">
            <?php echo $mensaje; ?>
        </div>
        
        <?php if (strpos($mensaje, '⚠️') !== false && isset($_GET['id'])): ?>
            <!-- Limpiar búsqueda después de error -->
            <script>
                setTimeout(function() {
                    window.location.href = 'editar_producto.php';
                }, 2000);
            </script>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php if ($producto): ?>
        <!-- FORMULARIO PARA EDITAR EL PRODUCTO -->
        <form class="form-editar" method="POST">
            
            <input type="hidden" name="id" value="<?php echo $producto['Id_producto']; ?>">

            <label>ID del Producto</label>
            <input type="text" value="<?php echo htmlspecialchars($producto['Id_producto']); ?>" readonly class="input-readonly">

            <label>Nombre del Producto</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['Nombre_producto']); ?>" required>

            <label>Precio</label>
            <input type="number" name="precio" step="0.01" value="<?php echo $producto['Precio']; ?>" required>

            <div class="row-editar">
                <div>
                    <label>Stock</label>
                    <input type="number" name="stock" value="<?php echo $producto['Stock']; ?>" required>
                </div>
                <div>
                    <label>Peso (gramos)</label>
                    <input type="number" name="peso" value="<?php echo $producto['Peso_gramos']; ?>" required>
                </div>
                <div>
                    <label>Modelo</label>
                    <input type="text" name="modelo" value="<?php echo htmlspecialchars($producto['Modelo']); ?>" required>
                </div>
            </div>

            <div class="buttons-editar-form">
                <button class="btn-azul-editar" type="submit">Guardar Cambios</button>
                <button class="btn-rosa-editar" type="button" onclick="window.location.href='editar_producto.php'">Cancelar</button>
            </div>
        </form>
    
    <?php else: ?>
        <!-- BUSCADOR -->
        <form class="form-editar-buscar" action="editar_producto.php" method="GET">
            <label>Buscar producto por ID o Nombre:</label>
            <input 
                type="text" 
                name="busqueda" 
                placeholder="Ingrese nombre, ID o modelo o escanee código de barras"
                value=""
                autofocus
            >
            
            <div class="buttons-editar">
                <button class="btn-azul-editar" type="submit">Buscar</button>
                <button class="btn-morado-editar" type="button" onclick="window.location.href='editar_producto.php?ver_todos=1'">Ver Todos</button>
                <button class="btn-rosa-editar" type="button" onclick="window.location.href='productos.php'">Regresar</button>
            </div>
        </form>

        <!-- TABLA DE RESULTADOS -->
        <?php if (!empty($productos_lista)): ?>
        <div class="resultados-editar">
            <?php if (!empty($busqueda)): ?>
                <h3>Resultados para: "<?php echo htmlspecialchars($busqueda); ?>"</h3>
            <?php else: ?>
                <h3>Todos los productos</h3>
            <?php endif; ?>
            
            <p class="contador-editar">Se encontraron <?php echo count($productos_lista); ?> producto(s)</p>
            
            <div class="tabla-container-editar">
                <table class="tabla-editar">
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
                        <?php foreach ($productos_lista as $prod): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($prod['Id_producto']); ?></td>
                            <td><strong><?php echo htmlspecialchars($prod['Nombre_producto']); ?></strong></td>
                            <td>$<?php echo number_format($prod['Precio'], 2); ?></td>
                            <td><?php echo htmlspecialchars($prod['Stock']); ?></td>
                            <td><?php echo htmlspecialchars($prod['Peso_gramos']); ?>g</td>
                            <td><?php echo htmlspecialchars($prod['Modelo']); ?></td>
                            <td>
                                <button 
                                    class="btn-editar-tabla" 
                                    onclick="window.location.href='editar_producto.php?id=<?php echo $prod['Id_producto']; ?>'">
                                    Editar
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif (!empty($busqueda) || isset($_GET['ver_todos'])): ?>
        <div class="sin-resultados-editar">
            <p>😕 No se encontraron productos</p>
            <button class="btn-morado-editar" onclick="window.location.href='editar_producto.php?ver_todos=1'">
                Ver todos los productos
            </button>
        </div>
        <?php endif; ?>
        
    <?php endif; ?>
    
</div>

</body>
</html>