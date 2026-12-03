<?php
declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
csrf_verificar();
$_SESSION = [];
session_destroy();
header('Location: ?p=inicio');
exit;
