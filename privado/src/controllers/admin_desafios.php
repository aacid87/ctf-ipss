<?php
declare(strict_types=1);

require_once __DIR__ . '/../views/navegacion.php';

$usuario = requiere_rol(['administrador']);
$pdo = db();
$mensaje = '';
$clase_mensaje = 'alerta-exito';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $id = (int) ($_POST['id'] ?? 0);
    $accion = (string) ($_POST['accion'] ?? '');
    if ($accion === 'publicar' || $accion === 'ocultar') {
        $publicar = $accion === 'publicar' ? 1 : 0;
        $pdo->prepare('UPDATE desafios SET publicado = ? WHERE id = ?')->execute([$publicar, $id]);
        registrar_evento((int) $usuario['id'], $publicar ? 'desafio_publicado' : 'desafio_ocultado', (string) $id);
        $mensaje = 'Actualizado.';
    } elseif ($accion === 'guardar_solucion') {
        $texto = trim(str_replace("\r\n", "\n", (string) ($_POST['solucion'] ?? '')));
        if (mb_strlen($texto) > 4000) {
            $mensaje = 'La solución supera los 4000 caracteres.';
            $clase_mensaje = 'alerta-aviso';
        } else {
            $pdo->prepare('UPDATE desafios SET solucion = ? WHERE id = ?')->execute([$texto === '' ? null : $texto, $id]);
            registrar_evento((int) $usuario['id'], 'solucion_actualizada', (string) $id);
            $mensaje = 'Solución guardada.';
        }
    }
}

$desafios = $pdo->query('SELECT id, codigo, nombre, publicado, solucion FROM desafios ORDER BY codigo')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Desafíos · Administración · Hacking Game IPSS</title>
<link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<?php render_navegacion($usuario); ?>
<main class="contenedor">
  <section class="panel">
    <h1>Publicación de desafíos</h1>
    <?php if ($mensaje !== ''): ?>
    <div class="alerta <?= e($clase_mensaje) ?>"><?= e($mensaje) ?></div>
    <?php endif; ?>
    <div class="tabla-contenedor">
    <table class="tabla">
      <tr><th>Código</th><th>Nombre</th><th>Estado</th><th></th></tr>
      <?php foreach ($desafios as $d): ?>
      <tr>
        <td class="mono"><?= e((string) $d['codigo']) ?></td>
        <td><?= e((string) $d['nombre']) ?></td>
        <td><?= $d['publicado'] ? 'Publicado' : 'Oculto' ?></td>
        <td>
          <form method="post" action="?p=admin_desafios">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
            <input type="hidden" name="accion" value="<?= $d['publicado'] ? 'ocultar' : 'publicar' ?>">
            <button type="submit" class="boton-chico"><?= $d['publicado'] ? 'Ocultar' : 'Publicar' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
    </div>
  </section>
  <section class="panel">
    <h2>Soluciones</h2>
    <p class="texto-suave">Solo el método de resolución, nunca la bandera. Las ven el docente y el administrador; el participante no.</p>
    <?php foreach ($desafios as $d): ?>
    <form class="formulario" method="post" action="?p=admin_desafios">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
      <input type="hidden" name="accion" value="guardar_solucion">
      <div class="campo">
        <label for="solucion_<?= (int) $d['id'] ?>"><?= e((string) $d['codigo']) ?> · <?= e((string) $d['nombre']) ?></label>
        <textarea id="solucion_<?= (int) $d['id'] ?>" name="solucion" rows="5" maxlength="4000"><?= e((string) ($d['solucion'] ?? '')) ?></textarea>
      </div>
      <button type="submit" class="boton-chico">Guardar solución</button>
    </form>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
