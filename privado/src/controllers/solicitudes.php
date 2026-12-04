<?php
declare(strict_types=1);

$admin = requiere_rol(['administrador']);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $accion = $_POST['accion'] ?? '';
    if ($id === false || !in_array($accion, ['aprobar', 'rechazar'], true)) {
        $mensaje = 'Solicitud no válida.';
    } else {
        $resultado = $accion === 'aprobar' ? 'aprobada' : 'rechazada';
        $estado = $accion === 'aprobar' ? 'aprobado' : 'bloqueado';
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("UPDATE solicitudes_registro SET resultado = ?, revisado_por = ?, revisado_en = NOW() WHERE id = ? AND resultado = 'pendiente'");
            $st->execute([$resultado, $admin['id'], $id]);
            if ($st->rowCount() === 1) {
                $pdo->prepare('UPDATE usuarios SET estado = ? WHERE id = (SELECT usuario_id FROM solicitudes_registro WHERE id = ?)')
                    ->execute([$estado, $id]);
                $pdo->commit();
                registrar_evento($admin['id'], $accion === 'aprobar' ? 'aprobar_registro' : 'rechazar_registro', 'solicitud ' . $id);
                $mensaje = $accion === 'aprobar' ? 'Solicitud aprobada.' : 'Solicitud rechazada.';
            } else {
                $pdo->rollBack();
                $mensaje = 'La solicitud ya fue resuelta o no existe.';
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}

$pendientes = db()->query("SELECT s.id, u.nickname, s.creado_en FROM solicitudes_registro s JOIN usuarios u ON u.id = s.usuario_id WHERE s.resultado = 'pendiente' ORDER BY s.id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Solicitudes de registro · Hacking Game IPSS</title>
</head>
<body>
<h1>Solicitudes de registro</h1>
<?php if ($mensaje !== ''): ?>
<p><?= e($mensaje) ?></p>
<?php endif; ?>
<?php if (count($pendientes) === 0): ?>
<p>No hay solicitudes pendientes.</p>
<?php else: ?>
<table border="1" cellpadding="4">
<tr><th>Nickname</th><th>Fecha</th><th>Acción</th></tr>
<?php foreach ($pendientes as $f): ?>
<tr>
<td><?= e((string) $f['nickname']) ?></td>
<td><?= e((string) $f['creado_en']) ?></td>
<td>
<form method="post" action="?p=solicitudes">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
<button type="submit" name="accion" value="aprobar">Aprobar</button>
<button type="submit" name="accion" value="rechazar">Rechazar</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<p><a href="?p=inicio">Volver al inicio</a></p>
</body>
</html>
