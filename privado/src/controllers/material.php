<?php
declare(strict_types=1);

$usuario = requiere_rol(['participante', 'docente', 'administrador']);

$codigo = (string) ($_GET['codigo'] ?? '');
$archivo = basename((string) ($_GET['archivo'] ?? ''));

$st = db()->prepare('SELECT codigo FROM desafios WHERE codigo = ? AND publicado = 1');
$st->execute([$codigo]);
$desafio = $st->fetch();

if (!$desafio || $archivo === '') {
    http_response_code(404);
    exit('Material no encontrado.');
}

$directorio = realpath(__DIR__ . '/../../../desafios/' . $desafio['codigo'] . '/material');
$ruta = $directorio !== false ? realpath($directorio . '/' . $archivo) : false;

if (
    $directorio === false
    || $ruta === false
    || strncmp($ruta, $directorio . DIRECTORY_SEPARATOR, strlen($directorio) + 1) !== 0
    || !is_file($ruta)
) {
    http_response_code(404);
    exit('Material no encontrado.');
}

registrar_evento((int) $usuario['id'], 'descarga_material', $desafio['codigo'] . '/' . $archivo);

header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="' . $archivo . '"');
header('Content-Length: ' . (string) filesize($ruta));
readfile($ruta);
exit;
