<?php
require_once 'verificar_sesion.php';

include 'Connection.php';
$conexion = new Connection();
$db = $conexion->connect();

$cortes = [];
$detalle_corte = null;
$ventas_corte = [];

// ============ FILTRO POR FECHAS ============
$fecha_inicio_filtro = $_GET['fecha_inicio'] ?? '';
$fecha_fin_filtro = $_GET['fecha_fin'] ?? '';
$resumen = null;

// ============ VER DETALLE DE CORTE ============
if (isset($_GET['ver_detalle']) && is_numeric($_GET['ver_detalle'])) {
    $id_reporte = $_GET['ver_detalle'];
    
    $sql_corte = "SELECT r.*, u.Nombre_usuario FROM reporte r 
                  JOIN usuarios u ON r.Id_usuario = u.Id_usuario 
                  WHERE r.Id_reporte = :id_reporte";
    $stmt_corte = $db->prepare($sql_corte);
    $stmt_corte->bindParam(':id_reporte', $id_reporte);
    $stmt_corte->execute();
    $detalle_corte = $stmt_corte->fetch(PDO::FETCH_ASSOC);
    
    if ($detalle_corte) {
        $sql_ventas = "SELECT * FROM venta WHERE Id_usuario = :id_usuario 
                       AND STR_TO_DATE(CONCAT(Fecha, ' ', Hora), '%Y-%m-%d %H:%i:%s') 
                       BETWEEN :fecha_inicio AND :fecha_cierre
                       ORDER BY Fecha DESC, Hora DESC";
        $stmt_ventas = $db->prepare($sql_ventas);
        $stmt_ventas->bindParam(':id_usuario', $detalle_corte['Id_usuario']);
        $stmt_ventas->bindParam(':fecha_inicio', $detalle_corte['Fecha_hora_inicio']);
        $stmt_ventas->bindParam(':fecha_cierre', $detalle_corte['Fecha_hora_cierre']);
        $stmt_ventas->execute();
        $ventas_corte = $stmt_ventas->fetchAll(PDO::FETCH_ASSOC);
    }
} 
// ============ VER LISTA DE CORTES ============
else {
    if ($_SESSION['Cargo'] === 'Administrador') {
        // Admin ve todos los cortes
        $sql = "SELECT r.*, u.Nombre_usuario FROM reporte r 
                JOIN usuarios u ON r.Id_usuario = u.Id_usuario";
        
        // Agregar filtro de fechas si existen
        if ($fecha_inicio_filtro && $fecha_fin_filtro) {
            $sql .= " WHERE DATE(r.Fecha_hora_cierre) BETWEEN :fecha_inicio AND :fecha_fin";
        }
        
        $sql .= " ORDER BY r.Fecha_hora_cierre DESC";
        $stmt = $db->prepare($sql);
        
        if ($fecha_inicio_filtro && $fecha_fin_filtro) {
            $stmt->bindParam(':fecha_inicio', $fecha_inicio_filtro);
            $stmt->bindParam(':fecha_fin', $fecha_fin_filtro);
        }
    } else {
        // Empleado ve solo sus cortes
        $id_usuario = $_SESSION['Id_usuario'];
        $sql = "SELECT * FROM reporte WHERE Id_usuario = :id_usuario";
        
        // Agregar filtro de fechas si existen
        if ($fecha_inicio_filtro && $fecha_fin_filtro) {
            $sql .= " AND DATE(Fecha_hora_cierre) BETWEEN :fecha_inicio AND :fecha_fin";
        }
        
        $sql .= " ORDER BY Fecha_hora_cierre DESC";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_usuario', $id_usuario);
        
        if ($fecha_inicio_filtro && $fecha_fin_filtro) {
            $stmt->bindParam(':fecha_inicio', $fecha_inicio_filtro);
            $stmt->bindParam(':fecha_fin', $fecha_fin_filtro);
        }
    }
    $stmt->execute();
    $cortes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ============ CALCULAR RESUMEN SI HAY FILTRO ============
    if ($fecha_inicio_filtro && $fecha_fin_filtro && !empty($cortes)) {
        $resumen = [
            'total_cortes' => count($cortes),
            'total_saldo_inicial' => 0,
            'total_ingresos' => 0,
            'total_saldo_final' => 0
        ];
        
        foreach ($cortes as $corte) {
            $resumen['total_saldo_inicial'] += $corte['Saldo_inicial'];
            $resumen['total_ingresos'] += $corte['Ingresos'];
            $resumen['total_saldo_final'] += $corte['Saldo_final'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ver Cortes de Caja</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        .contenedor {
            max-width: 1100px;
            margin: 20px auto;
            padding: 20px;
        }
        .boton-grupo {
            margin-bottom: 25px;
            text-align: center;
        }
        .boton-grupo button {
            background: #f0f0f0;
            color: #666;
            width: auto;
            padding: 10px 25px;
        }
        .boton-grupo button:hover {
            background: #ddd;
            color: #444;
        }
        
        /* === FILTRO DE FECHAS === */
        .filtro-fechas {
            background: linear-gradient(135deg, #e3f2fd, #f3e5f5);
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        }
        .filtro-fechas h3 {
            margin: 0 0 20px 0;
            color: #5a5a5a;
            text-align: center;
            font-size: 20px;
        }
        .filtro-form {
            display: flex;
            gap: 15px;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .filtro-form label {
            font-weight: 600;
            color: #555;
        }
        .filtro-form input[type="date"] {
            padding: 10px 15px;
            border: 2px solid #b39ddb;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
        }
        .filtro-form input[type="date"]:focus {
            border-color: #89cff0;
            box-shadow: 0 0 0 3px rgba(137, 207, 240, 0.2);
        }
        .filtro-form button {
            padding: 10px 25px;
            background: linear-gradient(90deg, #a4d8f0, #c6b7f0);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .filtro-form button:hover {
            background: linear-gradient(90deg, #c6b7f0, #a4d8f0);
            transform: translateY(-2px);
        }
        .btn-limpiar {
            background: #f0f0f0 !important;
            color: #666 !important;
        }
        .btn-limpiar:hover {
            background: #ddd !important;
            color: #444 !important;
        }
        
        /* === RESUMEN ESTADÍSTICO === */
        .resumen-periodo {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border: 3px solid #28a745;
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.15);
        }
        .resumen-periodo h3 {
            margin: 0 0 20px 0;
            color: #28a745;
            text-align: center;
            font-size: 22px;
        }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .resumen-item {
            background: white;
            padding: 18px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        .resumen-item span {
            display: block;
            font-size: 13px;
            color: #666;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .resumen-item strong {
            display: block;
            font-size: 24px;
            color: #28a745;
            font-weight: bold;
        }
        
        .sin-registros {
            text-align: center;
            color: #999;
            padding: 60px 20px;
            font-size: 18px;
        }
        .detalle-corte {
            background: white;
            padding: 30px;
            border-radius: 25px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .detalle-corte h3 {
            margin-top: 0;
            font-size: 22px;
            background: linear-gradient(90deg, #89cff0, #b39ddb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .detalle-fila {
            display: flex;
            justify-content: space-between;
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-size: 15px;
        }
        .detalle-fila span {
            font-weight: 600;
            color: #555;
        }
        .detalle-fila strong {
            color: #5a5a5a;
        }
        .detalle-resumen {
            background: linear-gradient(135deg, #e7f3ff, #f0e7ff);
            padding: 15px;
            border-radius: 15px;
            margin: 15px 0;
            font-weight: 600;
        }
        .detalle-final {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border: 2px solid #28a745;
            padding: 18px;
            border-radius: 15px;
            margin: 15px 0;
        }
        .detalle-final strong {
            color: #28a745;
            font-size: 20px;
        }
        .btn-ver {
            padding: 8px 18px;
            background: linear-gradient(90deg, #a4d8f0, #c6b7f0);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-ver:hover {
            background: linear-gradient(90deg, #c6b7f0, #a4d8f0);
            transform: translateY(-2px);
        }
        table {
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <header>
        <img src="imagenes/logo.jpg" alt="Logo" class="logo-menu">
        <h1>Cortes de Caja</h1>
        <p class="bienvenida">Usuario: <?php echo $_SESSION['usuario']; ?></p>
    </header>

    <main class="contenedor">

        <!-- DETALLE DE CORTE -->
        <?php if (isset($_GET['ver_detalle']) && $detalle_corte): ?>
            
            <div class="boton-grupo">
                <button onclick="window.location.href='ver_cortes.php'">← Volver a Cortes</button>
            </div>

            <div class="detalle-corte">
                <h3>Detalle del Corte #<?php echo $detalle_corte['Id_reporte']; ?></h3>
                
                <div class="detalle-fila">
                    <span>Empleado:</span>
                    <strong><?php echo $detalle_corte['Nombre_usuario']; ?></strong>
                </div>
                
                <div class="detalle-fila">
                    <span>Fecha Inicio:</span>
                    <strong><?php echo date('d/m/Y H:i', strtotime($detalle_corte['Fecha_hora_inicio'])); ?></strong>
                </div>
                
                <div class="detalle-fila">
                    <span>Fecha Cierre:</span>
                    <strong><?php echo date('d/m/Y H:i', strtotime($detalle_corte['Fecha_hora_cierre'])); ?></strong>
                </div>

                <div class="detalle-resumen">
                    <div class="detalle-fila" style="border: none;">
                        <span>Saldo Inicial:</span>
                        <strong>$<?php echo number_format($detalle_corte['Saldo_inicial'], 2); ?></strong>
                    </div>
                </div>

                <div class="detalle-resumen">
                    <div class="detalle-fila" style="border: none;">
                        <span>Total Ingresos:</span>
                        <strong>$<?php echo number_format($detalle_corte['Ingresos'], 2); ?></strong>
                    </div>
                </div>

                <div class="detalle-final">
                    <div class="detalle-fila" style="border: none;">
                        <span style="font-size: 18px;">SALDO FINAL:</span>
                        <strong>$<?php echo number_format($detalle_corte['Saldo_final'], 2); ?></strong>
                    </div>
                </div>
            </div>

            <h3 style="text-align: center; color: #5a5a5a; margin: 30px 0 15px 0;">
                Ventas en este período (<?php echo count($ventas_corte); ?> registros)
            </h3>
            
            <?php if (empty($ventas_corte)): ?>
                <p class="sin-registros">No hay ventas registradas en este período.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID Venta</th>
                            <th>Fecha/Hora</th>
                            <th>Total</th>
                            <th>Pago</th>
                            <th>Cambio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ventas_corte as $venta): ?>
                            <tr>
                                <td>#<?php echo $venta['Id_venta']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($venta['Fecha'])) . ' ' . $venta['Hora']; ?></td>
                                <td>$<?php echo number_format($venta['Total'], 2); ?></td>
                                <td>$<?php echo number_format($venta['Pago'], 2); ?></td>
                                <td>$<?php echo number_format($venta['Cambio'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

        <!-- LISTA DE CORTES -->
        <?php else: ?>
            
            <div class="boton-grupo">
                <button onclick="window.location.href='reportes.php'">← Volver al Menú</button>
            </div>

            <!-- FILTRO POR FECHAS -->
            <div class="filtro-fechas">
                <h3>📅 Filtrar Cortes por Período</h3>
                <form method="GET" class="filtro-form">
                    <label>Desde:</label>
                    <input type="date" name="fecha_inicio" value="<?php echo $fecha_inicio_filtro; ?>" required>
                    
                    <label>Hasta:</label>
                    <input type="date" name="fecha_fin" value="<?php echo $fecha_fin_filtro; ?>" required>
                    
                    <button type="submit">🔍 Buscar</button>
                    <button type="button" class="btn-limpiar" onclick="window.location.href='ver_cortes.php'">🔄 Limpiar</button>
                </form>
            </div>

            <!-- RESUMEN DEL PERÍODO -->
            <?php if ($resumen): ?>
                <div class="resumen-periodo">
                    <h3>📊 Resumen del Período: <?php echo date('d/m/Y', strtotime($fecha_inicio_filtro)) . ' al ' . date('d/m/Y', strtotime($fecha_fin_filtro)); ?></h3>
                    <div class="resumen-grid">
                        <div class="resumen-item">
                            <span>Total de Cortes</span>
                            <strong><?php echo $resumen['total_cortes']; ?></strong>
                        </div>
                        <div class="resumen-item">
                            <span>Total Saldo Inicial</span>
                            <strong>$<?php echo number_format($resumen['total_saldo_inicial'], 2); ?></strong>
                        </div>
                        <div class="resumen-item">
                            <span>Total Ingresos</span>
                            <strong>$<?php echo number_format($resumen['total_ingresos'], 2); ?></strong>
                        </div>
                        <div class="resumen-item">
                            <span>Saldo Final Total</span>
                            <strong>$<?php echo number_format($resumen['total_saldo_final'], 2); ?></strong>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (empty($cortes)): ?>
                <p class="sin-registros">📊 No hay cortes de caja registrados<?php echo ($fecha_inicio_filtro && $fecha_fin_filtro) ? ' en el período seleccionado' : ''; ?>.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <?php if ($_SESSION['Cargo'] === 'Administrador'): ?>
                                <th>Empleado</th>
                            <?php endif; ?>
                            <th>Saldo Inicial</th>
                            <th>Ingresos</th>
                            <th>Saldo Final</th>
                            <th>Fecha Inicio</th>
                            <th>Fecha Cierre</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cortes as $corte): ?>
                            <tr>
                                <td>#<?php echo $corte['Id_reporte']; ?></td>
                                <?php if ($_SESSION['Cargo'] === 'Administrador'): ?>
                                    <td><?php echo $corte['Nombre_usuario']; ?></td>
                                <?php endif; ?>
                                <td>$<?php echo number_format($corte['Saldo_inicial'], 2); ?></td>
                                <td>$<?php echo number_format($corte['Ingresos'], 2); ?></td>
                                <td><strong>$<?php echo number_format($corte['Saldo_final'], 2); ?></strong></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($corte['Fecha_hora_inicio'])); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($corte['Fecha_hora_cierre'])); ?></td>
                                <td>
                                    <a href="ver_cortes.php?ver_detalle=<?php echo $corte['Id_reporte']; ?>" class="btn-ver">Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

        <?php endif; ?>

    </main>
</body>
</html>