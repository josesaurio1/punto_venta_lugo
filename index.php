<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Acceso al Sistema</title>
  <link rel="stylesheet" href="estilos.css">

  <script>
    window.onload = function() {
      const bloqueoActivo = <?php echo isset($_SESSION['bloqueo_activo']) ? $_SESSION['bloqueo_activo'] : 0; ?>;
      if (bloqueoActivo > 0) iniciarContador(bloqueoActivo);
    };

    function iniciarContador(segundos) {
      const boton = document.getElementById("btnEntrar");
      const mensaje = document.getElementById("mensajeBloqueo");

      boton.disabled = true;
      let restante = segundos;

      const intervalo = setInterval(() => {
        mensaje.textContent = "Espere " + restante + " segundos para volver a intentar.";
        restante--;

        if (restante < 0) {
          clearInterval(intervalo);
          mensaje.textContent = "";
          boton.disabled = false;
        }
      }, 1000);
    }
  </script>
</head>

<body class="login-fondo">

  <!-- HEADER CORRECTO -->
  <div class="taller-header">
      <img src="imagenes/lugo.jpg" alt="Logo Taller Lugo">
      <h1>TALLER LUGO</h1>
      <div class="linea"></div>
      <p>Accesorios .925</p>
  </div>

  <!-- CONTENEDOR DEL LOGIN (no estaba cerrado bien) -->
  <div class="contenedor">

      <?php
      if (isset($_SESSION['error'])) {
          echo "<p style='color:red; font-weight:bold;'>" . $_SESSION['error'] . "</p>";
          unset($_SESSION['error']);
      }
      ?>

      <p id="mensajeBloqueo" style="color:red; font-weight:bold;"></p>

      <form action="login.php" method="POST">
          <input type="text" name="usuario" placeholder="Usuario" required>
          <input type="password" name="password" placeholder="Contraseña" required>
          <button id="btnEntrar" type="submit">Entrar</button>
      </form>

  </div> <!-- cierre REAL de contenedor -->

</body>
</html>

<?php
// Limpiar bloqueo si ya terminó
if (isset($_SESSION['bloqueado_hasta']) && time() >= $_SESSION['bloqueado_hasta']) {
    $_SESSION['bloqueo_activo'] = 0;
    $_SESSION['bloqueado_hasta'] = 0;
}
?>
