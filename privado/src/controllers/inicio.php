<?php
declare(strict_types=1);

require_once __DIR__ . '/../views/navegacion.php';

$u = usuario_actual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php if ($u === null): ?>
<main class="pantalla-acceso">
  <div class="caja-acceso">
    <img class="logo-acceso" src="assets/img/logo_ipss.png" alt="Instituto Profesional San Sebastián">
    <div class="panel centrado">
      <p class="consola centrado">hacking_game</p>
      <h1>Hacking Game IPSS</h1>
      <p class="texto-suave">Plataforma en construcción.</p>
      <p class="mt-1">
        <a class="boton" href="?p=login">Iniciar sesión</a>
        <a class="boton boton-secundario" href="?p=registro">Solicitar registro</a>
      </p>
    </div>
  </div>
</main>
<?php else: ?>
<?php render_navegacion($u); ?>
<main class="contenedor">
  <section class="encabezado">
    <div>
      <p class="consola">hacking_game</p>
      <h1>Bienvenido, <?= e((string) ($u['nickname'] ?? '')) ?></h1>
    </div>
  </section>
  <p><a class="boton" href="?p=desafios">Ir a los desafíos</a></p>
</main>
<?php endif; ?>
</body>
</html>
