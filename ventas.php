<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');


include 'Connection.php';
$conn = new Connection();
$conexion = $conn->connect();

// Crear carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// VARIABLES
$mensaje_error = '';
$venta_exitosa = false;
$id_venta_exitosa = 0;
$mostrar_modal_error = false;

/* ===========================================================
   CARGAR LISTA DE PRODUCTOS PARA VALIDACIÓN INSTANTÁNEA (SIN AJAX)
   =========================================================== */
$listaProductos = [];
$consulta = $conexion->query("SELECT Id_producto FROM productos");
while ($row = $consulta->fetch(PDO::FETCH_ASSOC)) {
    $listaProductos[] = $row['Id_producto'];
}

/* ===========================================================
   ELIMINAR PRODUCTO DEL CARRITO
   =========================================================== */
if (isset($_POST['eliminar'])) {
    $indice = $_POST['eliminar'];
    unset($_SESSION['carrito'][$indice]);
    $_SESSION['carrito'] = array_values($_SESSION['carrito']);
}

/* ===========================================================
   AGREGAR PRODUCTO
   =========================================================== */
if (isset($_POST['agregar'])) {
    $codigo = $_POST['codigo'];
    $cantidad = intval($_POST['cantidad']);

    $query = $conexion->prepare("SELECT * FROM productos WHERE Id_producto = ?");
    $query->execute([$codigo]);
    
    if ($query->rowCount() > 0) {
        $prod = $query->fetch(PDO::FETCH_ASSOC);

        // Validar stock
        if ($prod['Stock'] < $cantidad) {
            $mensaje_error = 'Stock insuficiente. Disponibles: ' . $prod['Stock'] . ', Solicitados: ' . $cantidad;
            $mostrar_modal_error = true;
        } else {

            // Ver si ya existe en carrito
            $producto_existe = false;
            foreach ($_SESSION['carrito'] as &$item) {
                if ($item['Id_producto'] == $prod['Id_producto']) {
                    $cantidad_total = $item['Cantidad'] + $cantidad;

                    if ($cantidad_total > $prod['Stock']) {
                        $mensaje_error = 'Stock insuficiente. Disponibles: ' . $prod['Stock'] . ', Total solicitado: ' . $cantidad_total;
                        $mostrar_modal_error = true;
                        break;
                    }

                    $item['Cantidad'] += $cantidad;
                    $item['Subtotal'] = $item['Precio'] * $item['Cantidad'];
                    $producto_existe = true;
                    break;
                }
            }

            // Agregar nuevo
            if (!$producto_existe && !$mensaje_error) {
                $subtotal = $prod['Precio'] * $cantidad;
                $_SESSION['carrito'][] = [
                    "Id_producto" => $prod['Id_producto'],
                    "Descripcion" => $prod['Modelo'],
                    "Precio" => $prod['Precio'],
                    "Cantidad" => $cantidad,
                    "Subtotal" => $subtotal
                ];
            }
        }
    } else {
        $mensaje_error = 'Producto no encontrado';
        $mostrar_modal_error = true;
    }
}

/* ===========================================================
   FINALIZAR VENTA
   =========================================================== */
if (isset($_POST['finalizar'])) {

    if (empty($_SESSION['carrito'])) {
        $mensaje_error = 'El carrito está vacío';
        $mostrar_modal_error = true;
    } else {

        $total = 0;
        foreach ($_SESSION['carrito'] as $item) {
            $total += $item['Subtotal'];
        }

        $id_usuario = $_SESSION['Id_usuario'];
        $fecha = date("Y-m-d");
        $hora = date("H:i:s");
        $pago = floatval($_POST['pago'] ?? 0);
        $cambio = $pago - $total;

        if ($pago < $total) {
            $mensaje_error = 'El pago es menor al total. Total: $' . number_format($total, 2) . ', Pago: $' . number_format($pago, 2);
            $mostrar_modal_error = true;

        } else {
            // Insertar venta
            $stmt = $conexion->prepare("INSERT INTO venta(Id_usuario, Total, Fecha, Hora, Pago, Cambio) VALUES(?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id_usuario, $total, $fecha, $hora, $pago, $cambio]);

            $id_venta = $conexion->lastInsertId();

            // Insertar detalles y restar stock
            foreach ($_SESSION['carrito'] as $item) {
                $stmt = $conexion->prepare("INSERT INTO detalle_venta(Id_venta, Id_producto, Cantidad, Precio, Subtotal)
                                            VALUES(?, ?, ?, ?, ?)");
                $stmt->execute([$id_venta, $item['Id_producto'], $item['Cantidad'], $item['Precio'], $item['Subtotal']]);

                $stmt_stock = $conexion->prepare("UPDATE productos SET Stock = Stock - ? WHERE Id_producto = ?");
                $stmt_stock->execute([$item['Cantidad'], $item['Id_producto']]);
            }

            $_SESSION['carrito'] = [];
            $venta_exitosa = true;
            $id_venta_exitosa = $id_venta;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ventas</title>
<link rel="stylesheet" href="estilos.css">

<style>
/* === Modal de Error === */
.modal {
  display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
  background: rgba(0, 0, 0, 0.6); justify-content: center; align-items: center;
  z-index: 1000;
}
.modal.active { display: flex; }
.modal-contenido {
  background: white; padding: 40px; border-radius: 15px; text-align: center;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3); max-width: 450px;
  animation: slideIn 0.3s ease-out;
}
.modal-contenido h2 {
  color: #f44336;
  margin: 0 0 15px 0;
  font-size: 28px;
}
.modal-contenido p {
  color: #333;
  font-size: 18px;
  margin: 20px 0;
}
.modal-contenido button {
  background: #f44336;
  color: white;
  padding: 12px 40px;
  font-size: 16px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: bold;
  margin-top: 25px;
  transition: background 0.3s ease;
}
.modal-contenido button:hover {
  background: #d32f2f;
}
.icon-error { font-size: 50px; margin-bottom: 15px; }

/* === Modal de Venta Exitosa === */
.modal-exitoso {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.7);
  backdrop-filter: blur(5px);
  z-index: 2000;
  justify-content: center;
  align-items: center;
}
.modal-exitoso.active {
  display: flex;
}
.modal-exitoso-contenido {
  background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
  padding: 45px 50px;
  border-radius: 25px;
  text-align: center;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  max-width: 480px;
  width: 90%;
  animation: slideIn 0.4s ease-out;
  border: 3px solid #4CAF50;
}
.modal-exitoso-icono {
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, #4CAF50, #66BB6A);
  color: white;
  font-size: 48px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 25px auto;
  box-shadow: 0 8px 20px rgba(76, 175, 80, 0.4);
  animation: bounce 0.6s ease;
}
.modal-exitoso-contenido h2 {
  color: #2c3e50;
  font-size: 32px;
  margin: 0 0 15px 0;
  font-weight: bold;
}
.modal-exitoso-texto {
  color: #5a6c7d;
  font-size: 18px;
  margin: 20px 0 35px 0;
}
.modal-exitoso-botones {
  display: flex;
  flex-direction: column;
  gap: 15px;
  margin-top: 30px;
}
.btn-modal-imprimir {
  background: linear-gradient(135deg, #4CAF50, #66BB6A);
  color: white;
  padding: 16px 35px;
  border-radius: 12px;
  font-weight: bold;
  font-size: 16px;
  text-decoration: none;
  display: inline-block;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
  border: none;
  cursor: pointer;
}
.btn-modal-imprimir:hover {
  background: linear-gradient(135deg, #66BB6A, #81C784);
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
}
.btn-modal-continuar {
  background: #e0e7ee;
  color: #5a6c7d;
  padding: 16px 35px;
  border-radius: 12px;
  font-weight: bold;
  font-size: 16px;
  border: none;
  cursor: pointer;
  transition: all 0.3s ease;
}
.btn-modal-continuar:hover {
  background: #cbd5e0;
  transform: translateY(-2px);
}

@keyframes slideIn {
  from { transform: translateY(-50px); opacity: 0; }
  to   { transform: translateY(0); opacity: 1; }
}
@keyframes bounce {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

/* === Botón Eliminar en Tabla === */
.btn-eliminar {
  background: #f44336 !important;
  color: white !important;
  padding: 5px 8px !important;
  border: none !important;
  border-radius: 4px !important;
  cursor: pointer;
  font-size: 12px;
  font-weight: bold;
  transition: background 0.3s ease;
  width: auto !important;
  height: auto !important;
}
</style>
</head>
<body>

<header><h2>Módulo de Ventas</h2></header>

<section class="contenido">

<!-- === MODAL DE ERROR === -->
<div id="modalError" class="modal <?php echo $mostrar_modal_error ? 'active' : ''; ?>">
  <div class="modal-contenido">
    <div class="icon-error">⚠️</div>
    <h2>Error</h2>
    <p><?php echo $mensaje_error; ?></p>
    <button onclick="cerrarModalError()">Aceptar</button>
  </div>
</div>

<!-- === MODAL DE VENTA EXITOSA === -->
<?php if ($venta_exitosa): ?>
<div id="modalExitoso" class="modal-exitoso active">
  <div class="modal-exitoso-contenido">
    <div class="modal-exitoso-icono">✓</div>
    <h2>Venta Exitosa</h2>
    <p class="modal-exitoso-texto">Venta #<?php echo str_pad($id_venta_exitosa, 5, '0', STR_PAD_LEFT); ?> registrada correctamente</p>
    <div class="modal-exitoso-botones">
      <a href="ticket.php?id=<?php echo $id_venta_exitosa; ?>" target="_blank" class="btn-modal-imprimir">
        🖨️ IMPRIMIR TICKET
      </a>
      <button onclick="location.href='ventas.php'" class="btn-modal-continuar">
        CONTINUAR SIN IMPRIMIR
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (!$venta_exitosa): ?>

<!-- === FORMULARIO DE AGREGAR PRODUCTO === -->
<form method="POST">
  <input type="text" name="codigo" id="codigo" placeholder="Código de producto" required>
  <input type="number" name="cantidad" id="cantidad" placeholder="Cantidad" min="1" required>
  <button type="submit" name="agregar">Agregar</button>
</form>

<!-- === TABLA DEL CARRITO === -->
<table>
  <tr>
    <th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th>Acción</th>
  </tr>

  <?php
  $total = 0;
  if (!empty($_SESSION['carrito'])) {
      foreach ($_SESSION['carrito'] as $indice => $p) {
          echo "<tr>
                  <td>{$p['Descripcion']}</td>
                  <td>$ {$p['Precio']}</td>
                  <td>{$p['Cantidad']}</td>
                  <td>$ {$p['Subtotal']}</td>
                  <td>
                    <form method='POST' style='display:inline;'>
                      <button type='submit' name='eliminar' value='$indice' class='btn-eliminar'>🗑️</button>
                    </form>
                  </td>
                </tr>";
          $total += $p['Subtotal'];
      }
  }
  ?>
</table>

<!-- === FINALIZAR VENTA === -->
<form method="POST" style="margin-top:20px; background:#f0f0f0; padding:15px; border-radius:8px;">
  <h3>Total: $<?php echo $total; ?></h3>

  <label>Pago del Cliente: $</label>
  <input type="number" id="pagoinput" name="pago" min="0" step="0.01">

  <h4>Cambio: $<span id="cambio">0.00</span></h4>

  <button type="submit" name="finalizar" id="btnFinalizar" style="margin-top:10px; padding:10px 25px; background:#4CAF50; color:white;">Finalizar Venta</button>
</form>

<?php endif; ?>

</section>

<button onclick="location.href='menu_principal.php'" style="margin-top: 20px;">Volver al menú</button>

<!-- ===========================================================
     PASAR LISTA DE PRODUCTOS A JAVASCRIPT (SIN AJAX)
     =========================================================== -->
<script>
const productosBD = <?php echo json_encode($listaProductos); ?>;
const campoCodigo = document.getElementById("codigo");
const campoCantidad = document.getElementById("cantidad");
const modalError = document.getElementById("modalError");

/* =========================================================
   VALIDAR CÓDIGO Y PASAR A CANTIDAD CON ENTER
   ========================================================= */
campoCodigo.addEventListener("blur", validarCodigo);
campoCodigo.addEventListener("keydown", function(e){
    if (e.key === "Enter") {
        e.preventDefault();
        validarCodigo();
    }
});

// Validar también cuando el usuario intenta hacer click en cantidad
campoCantidad.addEventListener("focus", function(e){
    if (campoCodigo.value.trim() !== "") {
        validarCodigo();
    }
});

function validarCodigo() {
    let codigo = parseInt(campoCodigo.value.trim());

    if (isNaN(codigo) || codigo === "") return;

    if (!productosBD.includes(codigo)) {
        mostrarError("Producto no encontrado");
        campoCodigo.value = "";
        campoCodigo.focus();
    } else {
        // Si el producto existe, pasar a cantidad
        campoCantidad.focus();
    }
}

/* =========================================================
   CERRAR MODAL CON ENTER
   ========================================================= */
document.addEventListener('keydown', function(event) {
    if (event.key === 'Enter' && modalError.classList.contains('active')) {
        event.preventDefault();
        cerrarModalError();
        campoCodigo.focus();
        campoCodigo.value = "";
    }
});

function mostrarError(msg) {
    modalError.classList.add('active');
    modalError.querySelector("p").textContent = msg;
}

function cerrarModalError() {
    modalError.classList.remove('active');
}

/* =========================================================
   CALCULAR CAMBIO
   ========================================================= */
const inputPago = document.getElementById('pagoinput');
const spanCambio = document.getElementById('cambio');
const btnFinalizar = document.getElementById('btnFinalizar');

if (inputPago && btnFinalizar) {
  inputPago.addEventListener('input', function() {
    const totalVenta = parseFloat(document.querySelector('form h3').textContent.match(/\d+/)[0]) || 0;
    const pago = parseFloat(this.value) || 0;
    const cambio = pago - totalVenta;
    spanCambio.textContent = cambio >= 0 ? cambio.toFixed(2) : '0.00';
    
    btnFinalizar.disabled = pago < totalVenta;
  });
  
  btnFinalizar.disabled = true;
}
</script>

</body>
</html>