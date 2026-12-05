<?php
declare(strict_types=1);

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
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Desafíos · Hacking Game IPSS</title>
</head>
<body>
<h1>Desafíos</h1>
<?php if (count($desafios) === 0): ?>
<p>Todavía no hay desafíos publicados.</p>
<?php else: ?>
<table border="1" cellpadding="4">
<tr><th>Código</th><th>Nombre</th><th>Categoría</th><th>Dificultad</th><th>Puntaje</th><th>Estado</th></tr>
<?php foreach ($desafios as $d): ?>
<tr>
<td><?= e((string) $d['codigo']) ?></td>
<td><a href="?p=desafio&codigo=<?= e((string) $d['codigo']) ?>"><?= e((string) $d['nombre']) ?></a></td>
<td><?= e((string) $d['categoria']) ?></td>
<td><?= str_repeat('★', (int) $d['dificultad']) ?></td>
<td><?= (int) $d['puntaje_bandera'] + (int) $d['puntaje_analisis'] ?></td>
<td><?= in_array((int) $d['id'], $resueltos, true) ? 'Resuelto' : '—' ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<p><a href="?p=inicio">Volver al inicio</a></p>
</body>
</html>
