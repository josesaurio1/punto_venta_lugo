<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');
include 'Connection.php';

$id_venta = $_GET['id'] ?? die("ID de venta no especificado");

$conexion = new Connection();
$db = $conexion->connect();

// Obtener datos de la venta
$stmt = $db->prepare("SELECT v.*, u.Nombre_usuario FROM venta v 
                      JOIN usuarios u ON v.Id_usuario = u.Id_usuario 
                      WHERE v.Id_venta = ?");
$stmt->execute([$id_venta]);
$venta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venta) {
    die("Venta no encontrada");
}

// Obtener detalles de la venta CON MODELO
$stmt = $db->prepare("SELECT dv.*, p.Modelo FROM detalle_venta dv 
                      JOIN productos p ON dv.Id_producto = p.Id_producto 
                      WHERE dv.Id_venta = ?");
$stmt->execute([$id_venta]);
$detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ticket de Venta #<?php echo $id_venta; ?></title>
  <style>
    body {
      font-family: Arial, sans-serif;
      max-width: 400px;
      margin: 0 auto;
      padding: 20px;
      background: white;
    }
    .ticket {
      border: 1px solid #000;
      padding: 20px;
      text-align: center;
      background: white;
    }
    .header {
      border-bottom: 2px dashed #000;
      padding-bottom: 10px;
      margin-bottom: 10px;
    }
    .ticket-number {
      font-size: 18px;
      font-weight: bold;
      margin: 10px 0;
    }
    .info {
      text-align: left;
      font-size: 12px;
      margin: 10px 0;
      border-bottom: 1px dashed #000;
      padding-bottom: 10px;
    }
    .products {
      text-align: left;
      font-size: 12px;
      margin: 10px 0;
      border-bottom: 1px dashed #000;
      padding-bottom: 10px;
    }
    .product-row {
      display: flex;
      justify-content: space-between;
      margin: 5px 0;
      font-size: 11px;
    }
    .product-name {
      flex: 1;
    }
    .product-qty {
      width: 40px;
      text-align: center;
    }
    .product-price {
      width: 50px;
      text-align: right;
    }
    .product-subtotal {
      width: 60px;
      text-align: right;
    }
    .totals {
      margin: 10px 0;
      border-bottom: 1px dashed #000;
      padding-bottom: 10px;
      font-size: 12px;
    }
    .total-row {
      display: flex;
      justify-content: space-between;
      margin: 5px 0;
    }
    .total-label {
      font-weight: bold;
    }
    .total-amount {
      font-weight: bold;
    }
    .footer {
      margin-top: 20px;
      font-size: 11px;
      text-align: center;
    }
    .print-btn {
      margin-top: 20px;
      padding: 10px 20px;
      background: #4CAF50;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }
    @media print {
      body {
        margin: 0;
        padding: 0;
      }
      .print-btn {
        display: none;
      }
    }
  </style>
</head>
<body>

<div class="ticket">
  <div class="header">
    <h2 style="margin: 0;">PUNTO DE VENTA LUGO</h2>
    <p style="margin: 5px 0; font-size: 12px;">Comprobante de Venta</p>
  </div>

  <div class="ticket-number">
    Ticket #<?php echo str_pad($venta['Id_venta'], 5, '0', STR_PAD_LEFT); ?>
  </div>

  <div class="info">
    <div><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($venta['Fecha'])); ?></div>
    <div><strong>Hora:</strong> <?php echo $venta['Hora']; ?></div>
    <div><strong>Vendedor:</strong> <?php echo $venta['Nombre_usuario']; ?></div>
  </div>

  <div class="products">
    <div style="display: flex; justify-content: space-between; margin-bottom: 5px; border-bottom: 1px solid #000; padding-bottom: 5px; font-weight: bold; font-size: 11px;">
      <div style="flex: 1;">Producto</div>
      <div style="width: 40px; text-align: center;">Qty</div>
      <div style="width: 50px; text-align: right;">Precio</div>
      <div style="width: 60px; text-align: right;">Subtotal</div>
    </div>

    <?php foreach ($detalles as $det): ?>
      <div class="product-row">
        <div class="product-name"><?php echo substr($det['Modelo'], 0, 35); ?></div>
        <div class="product-qty"><?php echo $det['Cantidad']; ?></div>
        <div class="product-price">$<?php echo number_format($det['Precio'], 2); ?></div>
        <div class="product-subtotal">$<?php echo number_format($det['Subtotal'], 2); ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="totals">
    <div class="total-row">
      <div>Subtotal:</div>
      <div>$<?php echo number_format($venta['Total'], 2); ?></div>
    </div>
    <div class="total-row">
      <div class="total-label">TOTAL:</div>
      <div class="total-amount">$<?php echo number_format($venta['Total'], 2); ?></div>
    </div>
    <div class="total-row" style="margin-top: 10px; border-top: 1px solid #000; padding-top: 10px;">
      <div>Pago:</div>
      <div>$<?php echo number_format($venta['Pago'], 2); ?></div>
    </div>
    <div class="total-row">
      <div class="total-label">CAMBIO:</div>
      <div class="total-amount">$<?php echo number_format($venta['Cambio'], 2); ?></div>
    </div>
  </div>

  <div class="footer">
    <p>Gracias por su compra</p>
    <p><?php echo date('d/m/Y H:i:s'); ?></p>
  </div>
</div>

<center>
  <button class="print-btn" onclick="window.print()">🖨️ Imprimir Ticket</button>
</center>

</body>
</html>