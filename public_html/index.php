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
    'registro' => 'registro.php',
    'login' => 'login.php',
    'salir' => 'salir.php',
    'solicitudes' => 'solicitudes.php',
    'desafios' => 'desafios.php',
    'desafio' => 'desafio.php',
    'clasificacion' => 'clasificacion.php',
    'material' => 'material.php',
    'admin_desafios' => 'admin_desafios.php',
    'evaluaciones' => 'evaluaciones.php',
    'reporte_clasificacion' => 'reporte_clasificacion.php',
    'admin_usuarios' => 'admin_usuarios.php',
];

$p = $_GET['p'] ?? 'inicio';
if (!is_string($p) || !array_key_exists($p, $rutas)) {
    http_response_code(404);
    exit('Página no encontrada.');
}

require __DIR__ . '/../privado/src/controllers/' . $rutas[$p];
