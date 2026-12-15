<?php
declare(strict_types=1);

require_once __DIR__ . '/../security/validacion.php';

// RF-13: el registro se abre solo si el interruptor está en 1 y la hora de la BD está dentro de la ventana.
// registro_desde / registro_hasta: 'AAAA-MM-DD HH:MM:SS' o vacío (sin límite). Un formato inválido deja el registro cerrado.
$cfg = db()->query("SELECT clave, valor FROM configuracion WHERE clave IN ('registro_abierto', 'registro_desde', 'registro_hasta')")
    ->fetchAll(PDO::FETCH_KEY_PAIR);
$desde = trim((string) ($cfg['registro_desde'] ?? ''));
$hasta = trim((string) ($cfg['registro_hasta'] ?? ''));
$formato_ok = static fn (string $v): bool => $v === '' || preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v) === 1;
$ahora = (string) db()->query('SELECT NOW()')->fetchColumn();
$abierto = ($cfg['registro_abierto'] ?? '') === '1'
    && $formato_ok($desde) && $formato_ok($hasta)
    && ($desde === '' || $ahora >= $desde)
    && ($hasta === '' || $ahora <= $hasta);
if (!$abierto) {
    exit('El registro está cerrado.');
}

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nickname = trim((string) ($_POST['nickname'] ?? ''));
    $clave = (string) ($_POST['clave'] ?? '');
    if (!nickname_valido($nickname) || mb_strlen($clave) < 12) {
        $mensaje = 'Revisa los datos. El nickname debe tener de 3 a 20 caracteres (letras, números, _ o -) y la clave al menos 12 caracteres.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO usuarios (nickname, clave_hash) VALUES (?, ?)')
                ->execute([$nickname, password_hash($clave, PASSWORD_DEFAULT)]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO solicitudes_registro (usuario_id, ip) VALUES (?, ?)')
                ->execute([$id, $_SERVER['REMOTE_ADDR'] ?? '']);
            $pdo->commit();
            registrar_evento($id, 'registro');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($ex->errorInfo[1] ?? 0) !== 1062) {
                throw $ex;
            }
        }
        $mensaje = 'Si los datos son válidos, tu solicitud quedó registrada y espera aprobación.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registro · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<main class="pantalla-acceso">
  <div class="caja-acceso">
    <img class="logo-acceso" src="assets/img/logo_ipss.png" alt="Instituto Profesional San Sebastián">
    <div class="panel">
      <p class="consola centrado">hacking_game</p>
      <h1 class="centrado">Registro</h1>
      <?php if ($mensaje !== ''): ?>
      <div class="alerta alerta-info"><?= e($mensaje) ?></div>
      <?php endif; ?>
      <form class="formulario" method="post" action="?p=registro">
        <div class="campo">
          <label for="nickname">Nickname (no uses tu nombre real)</label>
          <input type="text" id="nickname" name="nickname" minlength="3" maxlength="20" autocomplete="off" required>
        </div>
        <div class="campo">
          <label for="clave">Clave (mínimo 12 caracteres)</label>
          <input type="password" id="clave" name="clave" minlength="12" autocomplete="new-password" required>
        </div>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="boton-ancho">Solicitar registro</button>
      </form>
      <p class="enlaces"><a href="?p=inicio">Volver al inicio</a></p>
    </div>
  </div>
</main>
</body>
</html>
