<?php 
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

// Crear instancia de conexión
$conn = new Connection();
$conexion = $conn->connect();

// Recibir el ID o nombre del producto a buscar
$busqueda = $_POST['id'] ?? null;
$producto = null;

if ($busqueda) {
    try {
        // Buscar el producto por ID o por nombre
        $sql_buscar = "SELECT Id_producto, Nombre_producto, Precio, Stock, Peso_gramos, Modelo FROM productos 
                       WHERE Id_producto = :busqueda OR Nombre_producto LIKE :nombre";

        $stmt = $conexion->prepare($sql_buscar);
        $stmt->bindParam(':busqueda', $busqueda, PDO::PARAM_STR);
        $nombre_like = "%" . $busqueda . "%";
        $stmt->bindParam(':nombre', $nombre_like, PDO::PARAM_STR);
        $stmt->execute();

        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
        </script>";
    }
}

$conexion = null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar Producto</title>
    <link rel="stylesheet" href="estilos.css">
    
    <style>
        /* Reset y estilos base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #b5dcf7, #d1b8f7);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Contenedor principal */
        .buscar-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            backdrop-filter: blur(10px);
        }

        /* Título */
        .buscar-container h2 {
            text-align: center;
            background: linear-gradient(90deg, #89cff0, #b39ddb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 32px;
            margin-bottom: 30px;
            font-weight: 700;
        }

        /* Formulario */
        .buscar-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 30px;
        }

        .buscar-form input[type="text"] {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }

        .buscar-form input[type="text"]:focus {
            outline: none;
            border-color: #a4d8f0;
            box-shadow: 0 0 8px rgba(164, 216, 240, 0.5);
        }

        .buscar-form button {
            padding: 15px;
            background: linear-gradient(90deg, #a4d8f0, #c6b7f0);
            color: #444;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .buscar-form button:hover {
            background: linear-gradient(90deg, #c6b7f0, #a4d8f0);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        /* Sección de resultados */
        .resultado-section h3 {
            color: #333;
            font-size: 20px;
            margin-bottom: 15px;
            text-align: center;
        }

        /* Tabla de resultados */
        .tabla-resultados {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 25px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .tabla-resultados thead {
            background: linear-gradient(90deg, #a4d8f0, #c6b7f0);
        }

        .tabla-resultados thead th {
            padding: 12px;
            color: white;
            font-weight: 600;
            text-align: left;
            font-size: 14px;
        }

        .tabla-resultados tbody tr {
            background: white;
            transition: all 0.3s ease;
        }

        .tabla-resultados tbody tr:hover {
            background: #f8f9ff;
            transform: scale(1.01);
        }

        .tabla-resultados tbody td {
            padding: 10px;
            color: #555;
            border-bottom: 1px solid #eee;
        }

        .tabla-resultados tbody tr:last-child td {
            border-bottom: none;
        }

        /* Mensaje de no encontrado */
        .no-encontrado {
            padding: 20px;
            background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
            border-radius: 10px;
            text-align: center;
            color: #2d3436;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(253, 203, 110, 0.3);
        }

        .no-encontrado p {
            margin: 0;
            font-size: 16px;
        }

        /* Botón regresar */
        .btn-regresar {
            display: block;
            width: 100%;
            padding: 12px;
            background: #f7b7b7;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-regresar:hover {
            background: #f48a8a;
            transform: translateY(-3px);
        }

        /* Animaciones */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .tabla-resultados,
        .no-encontrado {
            animation: fadeIn 0.5s ease;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .buscar-container {
                padding: 25px;
            }

            .buscar-container h2 {
                font-size: 24px;
            }

            .tabla-resultados thead th,
            .tabla-resultados tbody td {
                padding: 10px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    
<div class="taller-header">
    <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
    <h1>TALLER LUGO</h1>
    <div class="linea"></div>
    <p>Accesorios .925</p>
</div>

<div class="buscar-container">
    <h2>Buscar Producto</h2>

    <form method="POST" class="buscar-form">
        <input type="text" name="id" placeholder="Ingrese ID del producto" required>
        <button type="submit">Buscar</button>
    </form>

    <?php if ($busqueda): ?>
        <div class="resultado-section">
            <h3>Datos del Producto:</h3>
            
            <?php if ($producto): ?>
                <table class="tabla-resultados">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Peso (g)</th>
                            <th>Modelo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= htmlspecialchars($producto["Id_producto"]) ?></td>
                            <td><?= htmlspecialchars($producto["Nombre_producto"]) ?></td>
                            <td>$<?= number_format($producto["Precio"], 2) ?></td>
                            <td><?= htmlspecialchars($producto["Stock"]) ?></td>
                            <td><?= htmlspecialchars($producto["Peso_gramos"]) ?></td>
                            <td><?= htmlspecialchars($producto["Modelo"]) ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-encontrado">
                    <p>⚠️ No se encontró ningún producto con: <strong><?= htmlspecialchars($busqueda) ?></strong></p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <a href="productos.php" class="btn-regresar">Regresar</a>
</div>

</body>
</html>