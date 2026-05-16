<?php
require_once 'verificar_sesion.php';

// Establecer zona horaria de México
date_default_timezone_set('America/Mexico_City');

// Verificar que esté verificado en reportes y sea administrador
if (!isset($_SESSION['usuario_reportes_verificado']) || $_SESSION['cargo_reportes'] !== 'Administrador') {
    header("Location: reportes.php");
    exit();
}

include 'Connection.php';
$conexion = new Connection();
$db = $conexion->connect();

$mensaje = '';
$tipo_mensaje = '';

// ============ GENERAR CORTE DE CAJA ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar_corte'])) {
    $id_usuario = $_POST['id_usuario'];
    
    // Obtener información del empleado seleccionado
    $sql_empleado = "SELECT Nombre_usuario FROM usuarios WHERE Id_usuario = :id_usuario";
    $stmt_empleado = $db->prepare($sql_empleado);
    $stmt_empleado->bindParam(':id_usuario', $id_usuario);
    $stmt_empleado->execute();
    $empleado = $stmt_empleado->fetch(PDO::FETCH_ASSOC);
    
    // Verificar si el empleado tiene saldo inicial y fecha de inicio en sesión
    if ($id_usuario == $_SESSION['Id_usuario'] && isset($_SESSION['saldo_inicial']) && isset($_SESSION['fecha_inicio_sesion'])) {
        // Usar los datos de la sesión actual
        $saldo_inicial = $_SESSION['saldo_inicial'];
        $fecha_inicio = $_SESSION['fecha_inicio_sesion'];
    } else {
        // Si es para otro empleado, necesitamos que el admin ingrese estos datos manualmente
        $saldo_inicial = floatval($_POST['saldo_inicial']);
        $fecha_inicio = !empty($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : date('Y-m-d H:i:s');
    }

    // Calcular ingresos (suma de todas las ventas del usuario desde la fecha de inicio)
    // IMPORTANTE: Convertir fecha_inicio al formato correcto para comparar
    $sql_ingresos = "SELECT COALESCE(SUM(Total), 0) as total_ingresos 
                     FROM venta 
                     WHERE Id_usuario = :id_usuario 
                     AND STR_TO_DATE(CONCAT(Fecha, ' ', Hora), '%Y-%m-%d %H:%i:%s') >= :fecha_inicio";
    $stmt_ingresos = $db->prepare($sql_ingresos);
    $stmt_ingresos->bindParam(':id_usuario', $id_usuario);
    $stmt_ingresos->bindParam(':fecha_inicio', $fecha_inicio);
    $stmt_ingresos->execute();
    $result_ingresos = $stmt_ingresos->fetch(PDO::FETCH_ASSOC);
    $ingresos = $result_ingresos['total_ingresos'];

    $saldo_final = $saldo_inicial + $ingresos;

    // Insertar reporte
    $sql_insert = "INSERT INTO reporte (Id_usuario, Saldo_inicial, Ingresos, Saldo_final, Fecha_hora_inicio, Fecha_hora_cierre) 
                   VALUES (:id_usuario, :saldo_inicial, :ingresos, :saldo_final, :fecha_inicio, NOW())";
    $stmt_insert = $db->prepare($sql_insert);
    $stmt_insert->bindParam(':id_usuario', $id_usuario);
    $stmt_insert->bindParam(':saldo_inicial', $saldo_inicial);
    $stmt_insert->bindParam(':ingresos', $ingresos);
    $stmt_insert->bindParam(':saldo_final', $saldo_final);
    $stmt_insert->bindParam(':fecha_inicio', $fecha_inicio);

    if ($stmt_insert->execute()) {
        $tipo_mensaje = 'exito';
        $mensaje = 'Corte de caja generado exitosamente para ' . $empleado['Nombre_usuario'] . ' desde ' . date('d/m/Y H:i', strtotime($fecha_inicio)) . '. Total ingresos: $' . number_format($ingresos, 2);
        
        // Limpiar saldo inicial solo si es el usuario actual
        if ($id_usuario == $_SESSION['Id_usuario']) {
            unset($_SESSION['saldo_inicial']);
            unset($_SESSION['fecha_inicio_sesion']);
            
            // Redirigir al menú principal después de 2 segundos
            header("refresh:2;url=menu_principal.php");
        }
    } else {
        $tipo_mensaje = 'error';
        $mensaje = 'Error al generar el corte de caja.';
    }
}

// ============ OBTENER LISTA DE USUARIOS ============
$usuarios = [];
$sql_usuarios = "SELECT Id_usuario, Nombre_usuario FROM usuarios ORDER BY Nombre_usuario";
$stmt_usuarios = $db->prepare($sql_usuarios);
$stmt_usuarios->execute();
$usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generar Reporte de Ventas</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        .contenedor {
            max-width: 650px;
            margin: 30px auto;
            padding: 20px;
        }
        .formulario {
            background: white;
            padding: 35px;
            border-radius: 25px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .formulario h2 {
            margin-top: 0;
            font-size: 24px;
            background: linear-gradient(90deg, #89cff0, #b39ddb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
        }
        .formulario label {
            display: block;
            margin-top: 18px;
            font-weight: 600;
            color: #555;
            font-size: 15px;
        }
        .formulario input,
        .formulario select {
            width: 93%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ddd;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
        }
        .formulario input:focus,
        .formulario select:focus {
            outline: none;
            border-color: #a4d8f0;
            box-shadow: 0 0 8px rgba(164, 216, 240, 0.5);
        }
        .formulario button {
            width: 48%;
            margin: 20px 1%;
            display: inline-block;
        }
        .btn-volver {
            background: #f0f0f0;
            color: #666;
        }
        .btn-volver:hover {
            background: #ddd;
            color: #444;
        }
        .mensaje {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 15px;
            text-align: center;
            font-weight: 500;
        }
        .mensaje.exito {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            font-size: 16px;
        }
        .mensaje.exito::after {
            content: " Redirigiendo al menú principal...";
            display: block;
            font-size: 13px;
            margin-top: 10px;
            color: #0c5460;
        }
        .mensaje.error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
        }
        .nota-info {
            color: #777;
            font-size: 13px;
            margin-top: 10px;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 8px;
            border-left: 3px solid #a4d8f0;
        }
        .info-sesion-actual {
            background: linear-gradient(135deg, #e7f3ff, #f0e7ff);
            padding: 15px;
            border-radius: 12px;
            margin: 15px 0;
            border-left: 4px solid #a4d8f0;
        }
        .info-sesion-actual p {
            margin: 5px 0;
            color: #555;
            font-size: 14px;
        }
        .info-sesion-actual strong {
            color: #5a5a5a;
        }
        .campos-extra {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: #fff9e6;
            border-radius: 12px;
            border-left: 3px solid #ffc107;
        }
        .campos-extra.visible {
            display: block;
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

    <header>
        <img src="imagenes/lugo.jpg" alt="Logo" class="logo-menu">
        <h1>Generar Reporte de Ventas</h1>
        <p class="bienvenida">Verificado como: <?php echo $_SESSION['nombre_usuario_reportes']; ?> (Administrador)</p>
    </header>

    <main class="contenedor">
        <?php if ($mensaje): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <div class="formulario">
            <h2>Generar Nuevo Corte de Caja</h2>
                
                <?php if (isset($_SESSION['saldo_inicial']) && isset($_SESSION['fecha_inicio_sesion'])): ?>
                <div class="info-sesion-actual">
                    <p><strong>📊 Tu sesión actual:</strong></p>
                    <p>💰 Saldo Inicial: <strong>$<?php echo number_format($_SESSION['saldo_inicial'], 2); ?></strong></p>
                    <p>🕐 Inicio: <strong><?php echo date('d/m/Y H:i', strtotime($_SESSION['fecha_inicio_sesion'])); ?></strong></p>
                    <p style="font-size: 12px; color: #999; margin-top: 8px;">Si generas tu propio corte, estos datos se usarán automáticamente.</p>
                </div>
                <?php endif; ?>

                <form method="POST" id="formCorte">
                    <label>Selecciona Usuario:</label>
                    <select name="id_usuario" id="selectUsuario" required onchange="verificarUsuario()">
                        <option value="">-- Selecciona un usuario --</option>
                        <?php foreach ($usuarios as $usuario): ?>
                            <option value="<?php echo $usuario['Id_usuario']; ?>" 
                                    <?php echo ($usuario['Id_usuario'] == $_SESSION['Id_usuario']) ? 'selected' : ''; ?>>
                                <?php echo $usuario['Nombre_usuario']; ?>
                                <?php echo ($usuario['Id_usuario'] == $_SESSION['Id_usuario']) ? ' (TÚ)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Campos extra solo si es otro usuario -->
                    <div id="camposExtra" class="campos-extra">
                        <p style="font-weight: 600; color: #856404; margin-bottom: 10px;">
                            ⚠️ Generando corte para otro usuario - Ingresa los datos manualmente:
                        </p>
                        
                        <label>Saldo Inicial ($):</label>
                        <input type="number" name="saldo_inicial" id="saldoManual" step="0.01" placeholder="0.00">

                        <label>Fecha/Hora Inicio:</label>
                        <input type="datetime-local" name="fecha_inicio" id="fechaManual">
                    </div>

                    <div class="nota-info">
                        📅 Si generas tu propio corte, se usarán los datos de tu sesión actual automáticamente.
                    </div>

                    <button type="submit" name="generar_corte">Generar Corte</button>
                    <button type="button" class="btn-volver" onclick="window.location.href='reportes.php'">Volver</button>
                </form>
            </div>
    </main>

    <script>
        function verificarUsuario() {
            const selectUsuario = document.getElementById('selectUsuario');
            const camposExtra = document.getElementById('camposExtra');
            const saldoManual = document.getElementById('saldoManual');
            const fechaManual = document.getElementById('fechaManual');
            const usuarioActual = <?php echo $_SESSION['Id_usuario']; ?>;
            
            if (selectUsuario.value != usuarioActual && selectUsuario.value != '') {
                // Es otro usuario, mostrar campos
                camposExtra.classList.add('visible');
                saldoManual.required = true;
            } else {
                // Es el usuario actual, ocultar campos
                camposExtra.classList.remove('visible');
                saldoManual.required = false;
            }
        }
        
        // Ejecutar al cargar
        window.onload = function() {
            verificarUsuario();
        };
    </script>
</body>
</html>