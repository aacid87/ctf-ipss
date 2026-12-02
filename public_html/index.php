<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/../privado/src/models/db.php';
require_once __DIR__ . '/../privado/src/security/sesion.php';
require_once __DIR__ . '/../privado/src/views/helpers.php';

$rutas = [
    'inicio' => 'inicio.php',
];

$p = $_GET['p'] ?? 'inicio';
if (!is_string($p) || !array_key_exists($p, $rutas)) {
    http_response_code(404);
    exit('Página no encontrada.');
}

require __DIR__ . '/../privado/src/controllers/' . $rutas[$p];
