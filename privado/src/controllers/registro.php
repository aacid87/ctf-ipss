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
<title>Registro · Hacking Game IPSS</title>
</head>
<body>
<h1>Registro</h1>
<?php if ($mensaje !== ''): ?>
<p><?= e($mensaje) ?></p>
<?php endif; ?>
<form method="post" action="?p=registro">
<p>
<label for="nickname">Nickname (no uses tu nombre real)</label><br>
<input type="text" id="nickname" name="nickname" minlength="3" maxlength="20" autocomplete="off" required>
</p>
<p>
<label for="clave">Clave (mínimo 12 caracteres)</label><br>
<input type="password" id="clave" name="clave" minlength="12" autocomplete="new-password" required>
</p>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<button type="submit">Solicitar registro</button>
</form>
<p><a href="?p=inicio">Volver al inicio</a></p>
</body>
</html>
