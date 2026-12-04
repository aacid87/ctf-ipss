<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once __DIR__ . '/../src/models/db.php';
require_once __DIR__ . '/../src/security/validacion.php';

function leer(string $pregunta, bool $oculto = false): string
{
    fwrite(STDOUT, $pregunta);
    if ($oculto && PHP_OS_FAMILY !== 'Windows') {
        shell_exec('stty -echo');
    }
    $v = trim((string) fgets(STDIN));
    if ($oculto && PHP_OS_FAMILY !== 'Windows') {
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $v;
}
