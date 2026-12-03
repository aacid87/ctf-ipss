<?php
declare(strict_types=1);

require __DIR__ . '/comun.php';

$nickname = leer('Nickname: ');
$clave = leer('Clave (mínimo 12): ', true);
if (!nickname_valido($nickname) || mb_strlen($clave) < 12) {
    exit("Datos no válidos.\n");
}
try {
    $st = db()->prepare("INSERT INTO usuarios (nickname, clave_hash, rol, estado) VALUES (?, ?, 'administrador', 'aprobado')");
    $st->execute([$nickname, password_hash($clave, PASSWORD_DEFAULT)]);
} catch (PDOException $ex) {
    if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {
        exit("Ese nickname ya existe.\n");
    }
    throw $ex;
}
registrar_evento((int) db()->lastInsertId(), 'crear_admin');
echo "Administrador creado.\n";
