<?php
declare(strict_types=1);

/**
 * Carga o actualiza la bandera de un desafío (challenge_flags.flag_hmac).
 * Uso: php privado/cli/cargar_bandera.php
 * La bandera se pide por teclado, oculta, y nunca queda en un archivo ni en el
 * historial de comandos. Se guarda solo como HMAC-SHA256 con el hmac_secreto
 * de este entorno (DM-24).
 */

require __DIR__ . '/comun.php';
require __DIR__ . '/../src/security/banderas.php';

$pdo = db();
$cfg = config();

$codigo = leer('Código del desafío (ej. D-01): ');

$st = $pdo->prepare('SELECT id, nombre FROM desafios WHERE codigo = :codigo');
$st->execute([':codigo' => $codigo]);
$desafio = $st->fetch();

if (!$desafio) {
    fwrite(STDERR, "No existe un desafío con ese código.\n");
    exit(1);
}

echo "Desafío encontrado: {$desafio['nombre']}\n";

$bandera = leer('Bandera (no se mostrará): ', true);

if (trim($bandera) === '') {
    fwrite(STDERR, "La bandera no puede estar vacía.\n");
    exit(1);
}

$hmac = calcular_hmac_bandera($bandera, $cfg['hmac_secreto']);
unset($bandera);

$st = $pdo->prepare(
    'INSERT INTO challenge_flags (desafio_id, flag_hmac) VALUES (:id, :hmac)
     ON DUPLICATE KEY UPDATE flag_hmac = VALUES(flag_hmac)'
);
$st->execute([':id' => $desafio['id'], ':hmac' => $hmac]);

echo "Bandera cargada para {$codigo}.\n";
