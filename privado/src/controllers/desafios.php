<?php
declare(strict_types=1);

require_once __DIR__ . '/../views/navegacion.php';

$usuario = requiere_rol(['participante', 'docente', 'administrador']);

$desafios = db()->query(
    "SELECT id, codigo, nombre, categoria, dificultad, puntaje_bandera, puntaje_analisis
     FROM desafios WHERE publicado = 1 ORDER BY codigo"
)->fetchAll();

$resueltos = [];
if ($usuario['rol'] === 'participante') {
    $st = db()->prepare('SELECT desafio_id FROM envios WHERE usuario_id = ? AND correcta = 1');
    $st->execute([$usuario['id']]);
    $resueltos = array_column($st->fetchAll(), 'desafio_id');
}

$clase_categoria = [
    'web' => 'etiqueta-web',
    'vulnerabilidades' => 'etiqueta-vulnerabilidades',
    'criptografia' => 'etiqueta-cripto',
    'forense' => 'etiqueta-forense',
];
$clase_dificultad = [
    1 => 'etiqueta-facil',
    2 => 'etiqueta-dificil',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Desafíos · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php render_navegacion($usuario); ?>
<main class="contenedor">
  <section class="encabezado">
    <div>
      <p class="consola">hacking_game</p>
      <h1>Desafíos</h1>
    </div>
  </section>
  <?php if (count($desafios) === 0): ?>
  <p class="texto-suave">Todavía no hay desafíos publicados.</p>
  <?php else: ?>
  <div class="grilla">
    <?php foreach ($desafios as $d): ?>
    <?php $resuelta = in_array((int) $d['id'], $resueltos, true); ?>
    <a class="tarjeta<?= $resuelta ? ' resuelto' : '' ?>" href="?p=desafio&codigo=<?= e((string) $d['codigo']) ?>">
      <p class="mono mb-1">
        <span class="etiqueta <?= e($clase_categoria[$d['categoria']] ?? '') ?>"><?= e((string) $d['categoria']) ?></span>
        <span class="etiqueta <?= e($clase_dificultad[(int) $d['dificultad']] ?? '') ?>"><?= str_repeat('★', (int) $d['dificultad']) ?></span>
      </p>
      <h2 class="tarjeta-titulo"><?= e((string) $d['codigo']) ?> · <?= e((string) $d['nombre']) ?></h2>
      <p class="tarjeta-texto"><?= $resuelta ? 'Resuelto' : 'Pendiente' ?></p>
      <p class="tarjeta-pie">
        <span class="puntos"><?= (int) $d['puntaje_bandera'] + (int) $d['puntaje_analisis'] ?> pts</span>
      </p>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
</body>
</html>
