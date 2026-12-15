<?php
declare(strict_types=1);

require_once __DIR__ . '/../views/navegacion.php';
require_once __DIR__ . '/../models/rubrica.php';

$usuario = requiere_rol(['docente']);
$pdo = db();

$mensaje = '';
$tipo_mensaje = 'exito';
$id = (int) ($_GET['id'] ?? $_POST['analisis_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $st = $pdo->prepare('SELECT a.id, d.dificultad FROM analisis a JOIN desafios d ON d.id = a.desafio_id WHERE a.id = ?');
    $st->execute([$id]);
    $objetivo = $st->fetch();
    if (!$objetivo) {
        http_response_code(404);
        exit('Análisis no encontrado.');
    }

    $puntos = [];
    foreach (rubrica_maximos((int) $objetivo['dificultad']) as $criterio => $max) {
        $pts = puntos_por_nivel($max, (string) ($_POST[$criterio] ?? ''));
        if ($pts === null) {
            $puntos = [];
            break;
        }
        $puntos[$criterio] = $pts;
    }
    $comentario = trim((string) ($_POST['comentario'] ?? ''));

    if ($puntos === []) {
        $mensaje = 'Elige un nivel para cada criterio.';
        $tipo_mensaje = 'error';
    } elseif (mb_strlen($comentario) > 2000) {
        $mensaje = 'El comentario no puede superar los 2000 caracteres.';
        $tipo_mensaje = 'error';
    } else {
        $pdo->prepare(
            'INSERT INTO evaluaciones (analisis_id, docente_id, causa, correccion, evidencia, claridad, comentario)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE docente_id = VALUES(docente_id), causa = VALUES(causa),
                 correccion = VALUES(correccion), evidencia = VALUES(evidencia),
                 claridad = VALUES(claridad), comentario = VALUES(comentario), evaluado_en = NOW()'
        )->execute([
            $id,
            $usuario['id'],
            $puntos['causa'],
            $puntos['correccion'],
            $puntos['evidencia'],
            $puntos['claridad'],
            $comentario === '' ? null : $comentario,
        ]);
        registrar_evento((int) $usuario['id'], 'analisis_evaluado', 'analisis=' . $id);
        $mensaje = 'Evaluación guardada.';
    }
}

$detalle = null;
$lista = [];
if ($id > 0) {
    $st = $pdo->prepare(
        'SELECT a.id, a.texto, a.enviado_en, u.nickname, d.codigo, d.nombre, d.pregunta, d.dificultad,
                ev.id AS ev_id, ev.causa, ev.correccion, ev.evidencia, ev.claridad, ev.comentario
         FROM analisis a
         JOIN usuarios u ON u.id = a.usuario_id
         JOIN desafios d ON d.id = a.desafio_id
         LEFT JOIN evaluaciones ev ON ev.analisis_id = a.id
         WHERE a.id = ?'
    );
    $st->execute([$id]);
    $detalle = $st->fetch();
    if (!$detalle) {
        http_response_code(404);
        exit('Análisis no encontrado.');
    }
} else {
    $lista = $pdo->query(
        'SELECT a.id, a.enviado_en, u.nickname, d.codigo, d.nombre, d.puntaje_analisis, ev.id AS ev_id,
                (ev.causa + ev.correccion + ev.evidencia + ev.claridad) AS total
         FROM analisis a
         JOIN usuarios u ON u.id = a.usuario_id
         JOIN desafios d ON d.id = a.desafio_id
         LEFT JOIN evaluaciones ev ON ev.analisis_id = a.id
         ORDER BY (ev.id IS NOT NULL), a.enviado_en ASC'
    )->fetchAll();
}

$niveles = ['logrado' => 'Logrado', 'parcial' => 'Parcial', 'no_logrado' => 'No logrado'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Evaluación de análisis · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php render_navegacion($usuario); ?>
<main class="contenedor">
  <?php if ($detalle === null): ?>
  <section class="encabezado">
    <div>
      <p class="consola">hacking_game</p>
      <h1>Evaluación de análisis</h1>
    </div>
  </section>
  <?php if (count($lista) === 0): ?>
  <p class="texto-suave">Todavía no hay análisis enviados.</p>
  <?php else: ?>
  <div class="tabla-contenedor">
    <table class="tabla">
      <thead>
        <tr><th>Participante</th><th>Desafío</th><th>Enviado</th><th>Estado</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($lista as $f): ?>
        <tr>
          <td><?= e((string) $f['nickname']) ?></td>
          <td class="mono"><?= e((string) $f['codigo']) ?> · <?= e((string) $f['nombre']) ?></td>
          <td><?= e((string) $f['enviado_en']) ?></td>
          <td><?= $f['ev_id'] === null ? 'Pendiente' : ((int) $f['total'] . ' / ' . (int) $f['puntaje_analisis'] . ' pts') ?></td>
          <td><a class="boton-chico" href="?p=evaluaciones&amp;id=<?= (int) $f['id'] ?>"><?= $f['ev_id'] === null ? 'Evaluar' : 'Revisar' ?></a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?php else: ?>
  <section class="panel">
    <p class="consola">hacking_game</p>
    <h1><?= e((string) $detalle['codigo']) ?> · <?= e((string) $detalle['nombre']) ?></h1>
    <p><strong>Participante:</strong> <?= e((string) $detalle['nickname']) ?> · <span class="texto-suave"><?= e((string) $detalle['enviado_en']) ?></span></p>
    <p><strong>Pregunta del desafío:</strong> <?= e((string) $detalle['pregunta']) ?></p>
    <div class="campo">
      <label>Análisis del participante</label>
      <p><?= nl2br(e((string) $detalle['texto'])) ?></p>
    </div>
    <?php if ($mensaje !== ''): ?>
    <div class="alerta alerta-<?= e($tipo_mensaje) ?>"><?= e($mensaje) ?></div>
    <?php endif; ?>
    <form class="formulario" method="post" action="?p=evaluaciones&amp;id=<?= (int) $detalle['id'] ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="analisis_id" value="<?= (int) $detalle['id'] ?>">
      <?php foreach (rubrica_maximos((int) $detalle['dificultad']) as $criterio => $max): ?>
      <?php $actual = $detalle['ev_id'] !== null ? nivel_por_puntos($max, (int) $detalle[$criterio]) : ''; ?>
      <div class="campo">
        <label for="<?= e($criterio) ?>"><?= e(rubrica_etiquetas()[$criterio]) ?> (máx. <?= $max ?> pts)</label>
        <select id="<?= e($criterio) ?>" name="<?= e($criterio) ?>" required>
          <option value="" disabled<?= $actual === '' ? ' selected' : '' ?>>Elige un nivel</option>
          <?php foreach ($niveles as $valor => $etiqueta): ?>
          <option value="<?= e($valor) ?>"<?= $actual === $valor ? ' selected' : '' ?>><?= e($etiqueta) ?> (<?= (int) puntos_por_nivel($max, $valor) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endforeach; ?>
      <div class="campo">
        <label for="comentario">Comentario para el participante (opcional)</label>
        <textarea id="comentario" name="comentario" rows="4" maxlength="2000"><?= e((string) ($detalle['comentario'] ?? '')) ?></textarea>
      </div>
      <button type="submit" class="boton-ancho">Guardar evaluación</button>
    </form>
    <p class="mt-1"><a href="?p=evaluaciones">Volver a la lista</a></p>
  </section>
  <?php endif; ?>
</main>
</body>
</html>
