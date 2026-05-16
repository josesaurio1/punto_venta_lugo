<?php
require_once 'verificar_sesion.php';
date_default_timezone_set('America/Mexico_City');

// Si se envía saldo inicial y no estaba registrado antes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saldo_inicial']) && !isset($_SESSION['saldo_inicial'])) {
    $_SESSION['saldo_inicial'] = floatval($_POST['saldo_inicial']);
    $_SESSION['fecha_inicio_sesion'] = date('Y-m-d H:i:s');
}

$tiene_saldo = isset($_SESSION['saldo_inicial']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Menú Principal</title>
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


<!-- INFORMACIÓN DE SESIÓN -->
<header>
    <p class="bienvenida">Bienvenido, <?php echo $_SESSION['usuario']; ?>!</p>

    <?php if ($tiene_saldo): ?>
      <p class="info-sesion">🕐 Turno iniciado: 
         <?php echo date('d/m/Y H:i', strtotime($_SESSION['fecha_inicio_sesion'])); ?>
      </p>
    <?php endif; ?>
</header>


<!-- MENÚ PRINCIPAL -->
<main class="menu-principal">

    <button class="btn-menu" onclick="window.location.href='ventas.php'">
      Ventas
    </button>

    <?php if ($_SESSION['Cargo'] === 'Administrador'): ?>
    <button class="btn-menu" onclick="window.location.href='usuarios.php'">
      Usuarios
    </button>
    <?php endif; ?>

    <button class="btn-menu" onclick="window.location.href='productos.php'">
      Productos
    </button>

    <button class="btn-menu" onclick="window.location.href='reportes.php'">
      Reportes
    </button>

    <form action="logout.php" method="POST">
      <button type="submit" class="btn-menu btn-rosa">Salir</button>
    </form>

</main>


<!-- ----- MODAL DE SALDO INICIAL ----- -->
<?php if (!$tiene_saldo): ?>
<div id="modalSaldo" class="modal-saldo activo">
    <div class="modal-contenido">
      <h2>💵 Saldo Inicial de Caja</h2>
      <p>Ingresa el saldo con el que inicias tu turno.</p>
      <p style="font-size: 13px; color: #999;">
          La hora se registrará automáticamente.
      </p>

      <form method="POST" id="formSaldo">
        <input 
          type="number" 
          name="saldo_inicial" 
          id="saldoInput"
          placeholder="0.00" 
          step="0.01" 
          min="0" 
          required 
          autofocus
        >

        <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
          <button type="submit" class="btn-menu" style="max-width: 200px;">
            Confirmar
          </button>

          <button type="button" onclick="cerrarSesion()" 
            class="btn-menu btn-rosa" style="max-width: 200px;">
            Cerrar Sesión
          </button>
        </div>
      </form>

    </div>
</div>
<?php endif; ?>


<script>
function cerrarSesion() {
  if (confirm('¿Seguro que deseas cerrar sesión?')) {
    window.location.href = 'logout.php';
  }
}

<?php if (!$tiene_saldo): ?>
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    e.preventDefault();
  }
});
<?php endif; ?>

document.getElementById('saldoInput')?.addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    document.getElementById('formSaldo').submit();
  }
});
</script>

</body>
</html>
