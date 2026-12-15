<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/db.php';

ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_verificar(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Solicitud no válida.');
    }
}

/** Usuario de la sesión. El rol y el estado se releen de la BD en cada solicitud: un bloqueo o un cambio de rol vale de inmediato. */
function usuario_actual(): ?array
{
    static $resuelto = false;
    if (!$resuelto) {
        $resuelto = true;
        $u = $_SESSION['usuario'] ?? null;
        if ($u !== null) {
            $st = db()->prepare('SELECT rol, estado FROM usuarios WHERE id = ?');
            $st->execute([(int) $u['id']]);
            $fila = $st->fetch();
            if ($fila === false || $fila['estado'] !== 'aprobado') {
                unset($_SESSION['usuario']);
            } else {
                $_SESSION['usuario']['rol'] = $fila['rol'];
            }
        }
    }
    return $_SESSION['usuario'] ?? null;
}

/** Responde 403; con sesión iniciada deja el intento en `eventos` (auditoría de control de acceso). Los visitantes anónimos no se registran. */
function acceso_denegado(?array $u): never
{
    if ($u !== null) {
        $p = $_GET['p'] ?? '';
        $ruta = is_string($p) ? mb_substr(preg_replace('/[^A-Za-z0-9_]/', '', $p), 0, 40) : '';
        registrar_evento((int) $u['id'], 'acceso_denegado', 'p=' . $ruta . ' rol=' . (string) $u['rol']);
    }
    http_response_code(403);
    exit('Acceso denegado.');
}

function requiere_rol(array $roles): array
{
    $u = usuario_actual();
    if ($u === null || !in_array($u['rol'], $roles, true)) {
        acceso_denegado($u);
    }
    return $u;
}
