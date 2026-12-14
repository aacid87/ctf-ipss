<?php
declare(strict_types=1);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nickname = trim((string) ($_POST['nickname'] ?? ''));
    $clave = (string) ($_POST['clave'] ?? '');
    $bloqueado = login_bloqueado($nickname);
    $st = db()->prepare('SELECT id, nickname, clave_hash, rol, estado FROM usuarios WHERE nickname = ?');
    $st->execute([$nickname]);
    $u = $st->fetch();
    if (!$bloqueado && $u && password_verify($clave, $u['clave_hash']) && $u['estado'] === 'aprobado') {
        session_regenerate_id(true);
        $_SESSION['usuario'] = ['id' => (int) $u['id'], 'nickname' => $u['nickname'], 'rol' => $u['rol']];
        registrar_evento((int) $u['id'], 'login_ok');
        header('Location: ?p=inicio');
        exit;
    }
    if ($bloqueado) {
        registrar_evento($u ? (int) $u['id'] : null, 'login_bloqueado', mb_substr($nickname, 0, 190));
        $mensaje = 'Demasiados intentos fallidos. Espera 10 minutos e inténtalo de nuevo.';
    } else {
        registrar_evento($u ? (int) $u['id'] : null, 'login_fallido', mb_substr($nickname, 0, 190));
        $mensaje = 'Nickname o clave incorrectos, o la cuenta aún no está aprobada.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<main class="pantalla-acceso">
  <div class="caja-acceso">
    <img class="logo-acceso" src="assets/img/logo_ipss.png" alt="Instituto Profesional San Sebastián">
    <div class="panel">
      <p class="consola centrado">hacking_game</p>
      <h1 class="centrado">Iniciar sesión</h1>
      <?php if ($mensaje !== ''): ?>
      <div class="alerta alerta-error"><?= e($mensaje) ?></div>
      <?php endif; ?>
      <form class="formulario" method="post" action="?p=login">
        <div class="campo">
          <label for="nickname">Nickname</label>
          <input type="text" id="nickname" name="nickname" maxlength="20" autocomplete="username" required>
        </div>
        <div class="campo">
          <label for="clave">Clave</label>
          <input type="password" id="clave" name="clave" autocomplete="current-password" required>
        </div>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="boton-ancho">Entrar</button>
      </form>
      <p class="enlaces"><a href="?p=registro">Solicitar registro</a> · <a href="?p=inicio">Volver al inicio</a></p>
    </div>
  </div>
</main>
</body>
</html>
