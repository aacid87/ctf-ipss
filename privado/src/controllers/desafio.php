<?php
declare(strict_types=1);

require __DIR__ . '/../security/banderas.php';
require_once __DIR__ . '/../views/navegacion.php';
require_once __DIR__ . '/../models/puntaje.php';

$usuario = requiere_rol(['participante', 'docente', 'administrador']);

$codigo = (string) ($_GET['codigo'] ?? $_POST['codigo'] ?? '');

$st = db()->prepare('SELECT * FROM desafios WHERE codigo = ? AND publicado = 1');
$st->execute([$codigo]);
$desafio = $st->fetch();

if (!$desafio) {
    http_response_code(404);
    exit('Desafío no encontrado.');
}

$archivos_material = [];
$directorio_material = realpath(__DIR__ . '/../../../desafios/' . $desafio['codigo'] . '/material');
if ($directorio_material !== false) {
    foreach (scandir($directorio_material) as $nombre_archivo) {
        if ($nombre_archivo !== '.' && $nombre_archivo !== '..' && is_file($directorio_material . '/' . $nombre_archivo)) {
            $archivos_material[] = $nombre_archivo;
        }
    }
    sort($archivos_material);
}

$st_an = db()->prepare('SELECT texto FROM analisis WHERE usuario_id = ? AND desafio_id = ?');
$st_an->execute([$usuario['id'], $desafio['id']]);
$texto_analisis_previo = (string) $st_an->fetchColumn();

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    if ($usuario['rol'] !== 'participante') {
        acceso_denegado($usuario);
    }

    $pdo = db();
    $accion = (string) ($_POST['accion'] ?? 'bandera');

    if ($accion === 'bandera') {
        $cfg = config();
        $limite = (int) obtener_configuracion($pdo, 'limite_envios', 5);
        $ventana = (int) obtener_configuracion($pdo, 'ventana_envios_min', 10);

        if (desafio_resuelto($pdo, (int) $usuario['id'], (int) $desafio['id'])) {
            $mensaje = 'Ya resolviste este desafío; no se aceptan más envíos.';
            $tipo_mensaje = 'aviso';
        } elseif (limite_alcanzado($pdo, (int) $usuario['id'], (int) $desafio['id'], $limite, $ventana)) {
            $mensaje = 'Superaste el límite de intentos. Espera unos minutos.';
            $tipo_mensaje = 'aviso';
        } else {
            $respuesta = (string) ($_POST['bandera'] ?? '');

            $st2 = $pdo->prepare('SELECT flag_hmac FROM challenge_flags WHERE desafio_id = ?');
            $st2->execute([$desafio['id']]);
            $hmac_guardado = $st2->fetchColumn();

            $correcta = $hmac_guardado !== false
                && bandera_es_correcta($respuesta, $hmac_guardado, $cfg['hmac_secreto']);

            $respuesta_hmac = calcular_hmac_bandera($respuesta, $cfg['hmac_secreto']);

            $st3 = $pdo->prepare(
                'INSERT INTO envios (usuario_id, desafio_id, respuesta_hmac, correcta, ip, enviado_en)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            );
            $st3->execute([
                $usuario['id'],
                $desafio['id'],
                $respuesta_hmac,
                $correcta ? 1 : 0,
                $_SERVER['REMOTE_ADDR'] ?? 'cli',
            ]);

            registrar_evento($usuario['id'], $correcta ? 'bandera_correcta' : 'bandera_incorrecta', $desafio['codigo']);

            $mensaje = $correcta ? '¡Correcto! Bandera validada.' : 'Bandera incorrecta.';
            $tipo_mensaje = $correcta ? 'exito' : 'error';
        }
    } elseif ($accion === 'pista') {
        $pista_id = (int) ($_POST['pista_id'] ?? 0);
        $st4 = $pdo->prepare('SELECT id FROM pistas WHERE id = ? AND desafio_id = ?');
        $st4->execute([$pista_id, $desafio['id']]);
        if ($st4->fetchColumn()) {
            $pdo->prepare('INSERT IGNORE INTO pistas_usadas (usuario_id, pista_id) VALUES (?, ?)')
                ->execute([$usuario['id'], $pista_id]);
            registrar_evento($usuario['id'], 'pista_abierta', $desafio['codigo'] . '#' . $pista_id);
        }
        $mensaje = 'Pista abierta.';
        $tipo_mensaje = 'exito';
    } elseif ($accion === 'analisis') {
        $texto = trim((string) ($_POST['texto_analisis'] ?? ''));
        $largo = mb_strlen($texto);
        if (!desafio_resuelto($pdo, (int) $usuario['id'], (int) $desafio['id'])) {
            $mensaje = 'Resuelve el desafío antes de enviar tu análisis.';
            $tipo_mensaje = 'error';
        } elseif ($largo < 50 || $largo > 4000) {
            $mensaje = 'El análisis debe tener entre 50 y 4000 caracteres.';
            $tipo_mensaje = 'error';
        } else {
            $pdo->prepare(
                'INSERT INTO analisis (usuario_id, desafio_id, texto, enviado_en) VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE texto = VALUES(texto), enviado_en = NOW()'
            )->execute([$usuario['id'], $desafio['id'], $texto]);
            registrar_evento($usuario['id'], 'analisis_enviado', $desafio['codigo']);
            $mensaje = 'Análisis guardado.';
            $tipo_mensaje = 'exito';
        }
    }
}

$puntos_bandera = puntos_bandera(db(), (int) $usuario['id'], (int) $desafio['id']);
$resuelto = $puntos_bandera !== null;

$st_pi = db()->prepare('SELECT id, orden, texto, costo FROM pistas WHERE desafio_id = ? ORDER BY orden');
$st_pi->execute([$desafio['id']]);
$pistas = $st_pi->fetchAll();

$st_ab = db()->prepare(
    'SELECT pista_id FROM pistas_usadas WHERE usuario_id = ?
     AND pista_id IN (SELECT id FROM pistas WHERE desafio_id = ?)'
);
$st_ab->execute([$usuario['id'], $desafio['id']]);
$ids_abiertas = array_column($st_ab->fetchAll(), 'pista_id');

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
<title><?= e((string) $desafio['nombre']) ?> · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php render_navegacion($usuario); ?>
<main class="contenedor">
  <section class="panel">
    <p class="mono mb-1">
      <span class="etiqueta <?= e($clase_categoria[$desafio['categoria']] ?? '') ?>"><?= e((string) $desafio['categoria']) ?></span>
      <span class="etiqueta <?= e($clase_dificultad[(int) $desafio['dificultad']] ?? '') ?>"><?= str_repeat('★', (int) $desafio['dificultad']) ?></span>
    </p>
    <h1><?= e((string) $desafio['codigo']) ?> · <?= e((string) $desafio['nombre']) ?></h1>
    <p><?= nl2br(e((string) $desafio['enunciado'])) ?></p>
    <p><strong>Pregunta:</strong> <?= e((string) $desafio['pregunta']) ?></p>
    <?php if (count($archivos_material) > 0): ?>
    <div class="campo">
      <label>Material para descargar</label>
      <p class="fila">
        <?php foreach ($archivos_material as $nombre_archivo): ?>
        <a class="boton-secundario boton-chico" href="?p=material&amp;codigo=<?= e((string) $desafio['codigo']) ?>&amp;archivo=<?= e($nombre_archivo) ?>"><?= e($nombre_archivo) ?></a>
        <?php endforeach; ?>
      </p>
    </div>
    <?php endif; ?>
    <?php if (count($pistas) > 0): ?>
    <div class="campo">
      <label>Pistas</label>
      <?php foreach ($pistas as $pista): ?>
        <?php if ($usuario['rol'] !== 'participante' || in_array($pista['id'], $ids_abiertas, true)): ?>
        <p class="alerta alerta-aviso">Pista <?= (int) $pista['orden'] ?><?= $usuario['rol'] !== 'participante' ? ' (−' . (int) $pista['costo'] . ' pts)' : '' ?>: <?= e((string) $pista['texto']) ?></p>
        <?php else: ?>
        <form method="post" action="?p=desafio" class="fila">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="codigo" value="<?= e((string) $desafio['codigo']) ?>">
          <input type="hidden" name="accion" value="pista">
          <input type="hidden" name="pista_id" value="<?= (int) $pista['id'] ?>">
          <button type="submit" class="boton-secundario boton-chico">Abrir pista <?= (int) $pista['orden'] ?> (−<?= (int) $pista['costo'] ?> pts)</button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($usuario['rol'] !== 'participante' && trim((string) ($desafio['solucion'] ?? '')) !== ''): ?>
    <div class="campo">
      <label>Solución (solo docente y administrador)</label>
      <p class="alerta alerta-aviso"><?= nl2br(e((string) $desafio['solucion'])) ?></p>
    </div>
    <?php endif; ?>
    <?php if ($mensaje !== ''): ?>
    <div class="alerta alerta-<?= e($tipo_mensaje) ?>"><?= e($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($usuario['rol'] === 'participante' && !$resuelto): ?>
    <form class="formulario" method="post" action="?p=desafio">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="codigo" value="<?= e((string) $desafio['codigo']) ?>">
      <input type="hidden" name="accion" value="bandera">
      <div class="campo bandera">
        <label for="bandera">Bandera</label>
        <input type="text" id="bandera" name="bandera" class="mono" required>
      </div>
      <button type="submit" class="boton-ancho">Enviar</button>
    </form>
    <?php endif; ?>
    <?php if ($usuario['rol'] === 'participante' && $resuelto): ?>
    <div class="alerta alerta-exito">Desafío resuelto: <?= (int) $puntos_bandera ?> pts de bandera.</div>
    <?php endif; ?>
    <?php if ($usuario['rol'] === 'participante' && $resuelto): ?>
    <form class="formulario" method="post" action="?p=desafio">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="codigo" value="<?= e((string) $desafio['codigo']) ?>">
      <input type="hidden" name="accion" value="analisis">
      <div class="campo">
        <label for="texto_analisis">Análisis y mitigación (causa, corrección, evidencia)</label>
        <textarea id="texto_analisis" name="texto_analisis" rows="8" minlength="50" maxlength="4000" required><?= e($texto_analisis_previo) ?></textarea>
      </div>
      <button type="submit" class="boton-ancho">Guardar análisis</button>
    </form>
    <?php endif; ?>
    <?php if ($usuario['rol'] === 'participante' && !$resuelto): ?>
    <p class="texto-suave">Resuelve el desafío para enviar tu análisis.</p>
    <?php endif; ?>
    <p class="mt-1"><a href="?p=desafios">Volver a los desafíos</a></p>
  </section>
</main>
</body>
</html>
