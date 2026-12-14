<?php
declare(strict_types=1);

function config(): array
{
    static $c = null;
    if ($c === null) {
        $c = require __DIR__ . '/../../config.php';
    }
    return $c;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config();
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $c['db_host'] ?? '127.0.0.1',
            $c['db_nombre'] ?? 'db_ctf_ipss'
        );
        $pdo = new PDO($dsn, $c['db_usuario'], $c['db_clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function registrar_evento(?int $usuarioId, string $accion, ?string $detalle = null): void
{
    $st = db()->prepare('INSERT INTO eventos (usuario_id, accion, detalle, ip) VALUES (?, ?, ?, ?)');
    $st->execute([$usuarioId, $accion, $detalle, $_SERVER['REMOTE_ADDR'] ?? 'cli']);
}

/** Cuenta los login_fallido del nickname en la ventana; el conteo es por nickname porque en el túnel todas las IP son 127.0.0.1. */
function login_bloqueado(string $nickname, int $maxFallos = 5, int $ventanaMin = 10): bool
{
    $st = db()->prepare(
        "SELECT COUNT(*) FROM eventos WHERE accion = 'login_fallido' AND detalle = ? "
        . 'AND creado_en >= (NOW() - INTERVAL ' . (int) $ventanaMin . ' MINUTE)'
    );
    $st->execute([mb_substr($nickname, 0, 190)]);
    return (int) $st->fetchColumn() >= $maxFallos;
}
