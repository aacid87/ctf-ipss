<?php
declare(strict_types=1);

require_once __DIR__ . '/../security/validacion.php';

$abierto = db()->query("SELECT valor FROM configuracion WHERE clave = 'registro_abierto'")->fetchColumn();
if ($abierto !== '1') {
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
