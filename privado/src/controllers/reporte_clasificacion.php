<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/puntaje.php';

$usuario = requiere_rol(['docente', 'administrador']);

/** Evita que una hoja de cálculo interprete un texto como fórmula. */
function csv_seguro(string $valor): string
{
    return ($valor !== '' && strpos('=+-@', $valor[0]) !== false) ? "'" . $valor : $valor;
}

$tabla = clasificacion(db());

registrar_evento((int) $usuario['id'], 'reporte_clasificacion', 'filas=' . count($tabla));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="clasificacion_' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$salida = fopen('php://output', 'w');
fwrite($salida, "\xEF\xBB\xBF");
fputcsv($salida, ['puesto', 'nickname', 'desafios_resueltos', 'puntos_bandera', 'puntos_analisis', 'puntos_total'], ',', '"', '');
foreach ($tabla as $fila) {
    fputcsv($salida, [
        (int) $fila['puesto'],
        csv_seguro((string) $fila['nickname']),
        (int) $fila['resueltos'],
        (int) $fila['puntos_bandera'],
        (int) $fila['puntos_analisis'],
        (int) $fila['puntos'],
    ], ',', '"', '');
}
fclose($salida);
exit;
