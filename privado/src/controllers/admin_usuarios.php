<?php
declare(strict_types=1);

require_once __DIR__ . '/../views/navegacion.php';

$admin = requiere_rol(['administrador']);

$roles = ['participante', 'docente', 'administrador'];
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $pdo = db();
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $accion = $_POST['accion'] ?? '';
    $rol_nuevo = $_POST['rol'] ?? '';
    $objetivo = false;
    if ($id !== false) {
        $st = $pdo->prepare("SELECT id, rol, estado FROM usuarios WHERE id = ? AND estado IN ('aprobado', 'bloqueado') AND NOT EXISTS (SELECT 1 FROM solicitudes_registro s WHERE s.usuario_id = usuarios.id AND s.resultado = 'rechazada')");
        $st->execute([$id]);
        $objetivo = $st->fetch();
    }
    if ($objetivo === false || !in_array($accion, ['cambiar_rol', 'bloquear', 'desbloquear'], true)) {
        $mensaje = 'Solicitud no válida.';
    } elseif ((int) $objetivo['id'] === (int) $admin['id']) {
        $mensaje = 'No puedes modificar tu propia cuenta.';
    } elseif ($accion === 'cambiar_rol') {
        if (!is_string($rol_nuevo) || !in_array($rol_nuevo, $roles, true)) {
            $mensaje = 'Rol no válido.';
        } elseif ($rol_nuevo === $objetivo['rol']) {
            $mensaje = 'El usuario ya tiene ese rol.';
        } else {
            $pdo->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$rol_nuevo, $objetivo['id']]);
            registrar_evento((int) $admin['id'], 'cambiar_rol', 'usuario ' . $objetivo['id'] . ' ' . $objetivo['rol'] . ' a ' . $rol_nuevo);
            $mensaje = 'Rol actualizado.';
        }
    } elseif ($accion === 'bloquear' && $objetivo['estado'] === 'aprobado') {
        $pdo->prepare("UPDATE usuarios SET estado = 'bloqueado' WHERE id = ?")->execute([$objetivo['id']]);
        registrar_evento((int) $admin['id'], 'bloquear_usuario', 'usuario ' . $objetivo['id']);
        $mensaje = 'Usuario bloqueado.';
    } elseif ($accion === 'desbloquear' && $objetivo['estado'] === 'bloqueado') {
        $pdo->prepare("UPDATE usuarios SET estado = 'aprobado' WHERE id = ?")->execute([$objetivo['id']]);
        registrar_evento((int) $admin['id'], 'desbloquear_usuario', 'usuario ' . $objetivo['id']);
        $mensaje = 'Usuario desbloqueado.';
    } else {
        $mensaje = 'La acción no corresponde al estado actual del usuario.';
    }
}

$usuarios = db()->query("SELECT id, nickname, rol, estado FROM usuarios WHERE estado IN ('aprobado', 'bloqueado') AND NOT EXISTS (SELECT 1 FROM solicitudes_registro s WHERE s.usuario_id = usuarios.id AND s.resultado = 'rechazada') ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Usuarios · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php render_navegacion($admin); ?>
<main class="contenedor">
  <section class="encabezado">
    <div>
      <p class="consola">hacking_game</p>
      <h1>Usuarios</h1>
    </div>
  </section>
  <?php if ($mensaje !== ''): ?>
  <div class="alerta alerta-info"><?= e($mensaje) ?></div>
  <?php endif; ?>
  <?php if (count($usuarios) === 0): ?>
  <p class="texto-suave">No hay usuarios aprobados ni bloqueados.</p>
  <?php else: ?>
  <div class="tabla-contenedor">
    <table class="tabla">
      <tr><th>Nickname</th><th>Rol</th><th>Estado</th><th>Bloqueo</th></tr>
      <?php foreach ($usuarios as $f): ?>
      <tr>
        <td><?= e((string) $f['nickname']) ?></td>
        <?php if ((int) $f['id'] === (int) $admin['id']): ?>
        <td><?= e((string) $f['rol']) ?></td>
        <td><?= e((string) $f['estado']) ?></td>
        <td class="texto-suave">Tu cuenta</td>
        <?php else: ?>
        <td>
          <form method="post" action="?p=admin_usuarios" class="fila">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
            <select name="rol" aria-label="Rol de <?= e((string) $f['nickname']) ?>">
              <?php foreach ($roles as $r): ?>
              <option value="<?= e($r) ?>"<?= $r === $f['rol'] ? ' selected' : '' ?>><?= e($r) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" name="accion" value="cambiar_rol" class="boton-chico">Cambiar</button>
          </form>
        </td>
        <td><?= e((string) $f['estado']) ?></td>
        <td>
          <form method="post" action="?p=admin_usuarios" class="fila">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
            <?php if ($f['estado'] === 'aprobado'): ?>
            <button type="submit" name="accion" value="bloquear" class="boton-peligro boton-chico">Bloquear</button>
            <?php else: ?>
            <button type="submit" name="accion" value="desbloquear" class="boton-exito boton-chico">Desbloquear</button>
            <?php endif; ?>
          </form>
        </td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>
</main>
</body>
</html>
