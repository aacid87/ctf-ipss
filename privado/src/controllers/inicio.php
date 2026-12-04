<?php
declare(strict_types=1);

$u = usuario_actual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Hacking Game IPSS</title>
</head>
<body>
<h1>Hacking Game IPSS</h1>
<?php if ($u === null): ?>
<p>Plataforma en construcción.</p>
<p><a href="?p=login">Iniciar sesión</a> · <a href="?p=registro">Solicitar registro</a></p>
<?php else: ?>
<p>Sesión iniciada como <?= e((string) ($u['nickname'] ?? '')) ?>.</p>
<?php if (($u['rol'] ?? '') === 'administrador'): ?>
<p><a href="?p=solicitudes">Solicitudes de registro</a></p>
<?php endif; ?>
<form method="post" action="?p=salir">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<button type="submit">Cerrar sesión</button>
</form>
<?php endif; ?>
</body>
</html>
