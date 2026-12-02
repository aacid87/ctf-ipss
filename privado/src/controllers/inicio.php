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
<?php else: ?>
<p>Sesión iniciada como <?= e((string) ($u['nombre'] ?? '')) ?>.</p>
<?php endif; ?>
</body>
</html>
