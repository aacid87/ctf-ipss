<?php
declare(strict_types=1);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nickname = trim((string) ($_POST['nickname'] ?? ''));
    $clave = (string) ($_POST['clave'] ?? '');
    $st = db()->prepare('SELECT id, nickname, clave_hash, rol, estado FROM usuarios WHERE nickname = ?');
    $st->execute([$nickname]);
    $u = $st->fetch();
    if ($u && password_verify($clave, $u['clave_hash']) && $u['estado'] === 'aprobado') {
        session_regenerate_id(true);
        $_SESSION['usuario'] = ['id' => (int) $u['id'], 'nickname' => $u['nickname'], 'rol' => $u['rol']];
        registrar_evento((int) $u['id'], 'login_ok');
        header('Location: ?p=inicio');
        exit;
    }
    registrar_evento($u ? (int) $u['id'] : null, 'login_fallido', mb_substr($nickname, 0, 190));
    $mensaje = 'Nickname o clave incorrectos, o la cuenta aún no está aprobada.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Iniciar sesión · Hacking Game IPSS</title>
</head>
<body>
<h1>Iniciar sesión</h1>
<?php if ($mensaje !== ''): ?>
<p><?= e($mensaje) ?></p>
<?php endif; ?>
<form method="post" action="?p=login">
<p>
<label for="nickname">Nickname</label><br>
<input type="text" id="nickname" name="nickname" maxlength="20" autocomplete="username" required>
</p>
<p>
<label for="clave">Clave</label><br>
<input type="password" id="clave" name="clave" autocomplete="current-password" required>
</p>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<button type="submit">Entrar</button>
</form>
<p><a href="?p=registro">Solicitar registro</a> · <a href="?p=inicio">Volver al inicio</a></p>
</body>
</html>
