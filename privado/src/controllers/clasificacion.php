<?php
declare(strict_types=1);

require_once __DIR__ . '/../views/navegacion.php';
require_once __DIR__ . '/../models/puntaje.php';

$usuario = requiere_rol(['participante', 'docente', 'administrador']);

$tabla = clasificacion(db());
$total = count($tabla);

$mio = null;
if ($usuario['rol'] === 'participante') {
    foreach ($tabla as $fila) {
        if ((int) $fila['usuario_id'] === (int) $usuario['id']) {
            $mio = $fila;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Clasificación · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php render_navegacion($usuario); ?>
<main class="contenedor">
  <section class="encabezado">
    <div>
      <p class="consola">hacking_game</p>
      <h1>Clasificación</h1>
    </div>
  </section>
  <?php if ($usuario['rol'] === 'participante'): ?>
  <section class="panel">
    <?php if ($mio !== null): ?>
    <p><strong>Tu puesto:</strong> <?= (int) $mio['puesto'] ?> de <?= $total ?></p>
    <p><strong>Tu puntaje:</strong> <?= (int) $mio['puntos'] ?> pts</p>
    <p><strong>Desafíos resueltos:</strong> <?= (int) $mio['resueltos'] ?></p>
    <?php else: ?>
    <p class="texto-suave">Todavía no tienes puntaje.</p>
    <?php endif; ?>
  </section>
  <?php elseif ($total === 0): ?>
  <p class="texto-suave">Todavía no hay participantes aprobados.</p>
  <?php else: ?>
  <section class="panel">
    <div class="tabla-contenedor">
    <table class="tabla">
      <thead>
        <tr><th>Puesto</th><th>Nickname</th><th class="numero">Puntos</th><th class="numero">Resueltos</th></tr>
      </thead>
      <tbody>
        <?php foreach ($tabla as $fila): ?>
        <tr>
          <td><?= (int) $fila['puesto'] ?></td>
          <td><?= e((string) $fila['nickname']) ?></td>
          <td class="numero"><?= (int) $fila['puntos'] ?></td>
          <td class="numero"><?= (int) $fila['resueltos'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
  <?php endif; ?>
</main>
</body>
</html>
