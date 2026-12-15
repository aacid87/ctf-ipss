<?php
declare(strict_types=1);

/** ¿El participante ya envió la bandera correcta de este desafío? */
function desafio_resuelto(PDO $pdo, int $usuarioId, int $desafioId): bool
{
    $st = $pdo->prepare('SELECT 1 FROM envios WHERE usuario_id = ? AND desafio_id = ? AND correcta = 1 LIMIT 1');
    $st->execute([$usuarioId, $desafioId]);
    return $st->fetchColumn() !== false;
}

/**
 * Puntos de bandera del desafío: puntaje_bandera menos el costo de las pistas abiertas
 * hasta el momento de la primera bandera correcta (mínimo 0). null si no está resuelto.
 */
function puntos_bandera(PDO $pdo, int $usuarioId, int $desafioId): ?int
{
    $st = $pdo->prepare(<<<'SQL'
        SELECT CAST(d.puntaje_bandera AS SIGNED) - COALESCE((
                   SELECT SUM(p.costo)
                   FROM pistas_usadas pu
                   JOIN pistas p ON p.id = pu.pista_id
                   WHERE pu.usuario_id = ? AND p.desafio_id = d.id AND pu.abierta_en <= r.resuelto_en
               ), 0) AS pts
        FROM desafios d
        JOIN (
            SELECT desafio_id, MIN(enviado_en) AS resuelto_en
            FROM envios
            WHERE usuario_id = ? AND desafio_id = ? AND correcta = 1
            GROUP BY desafio_id
        ) r ON r.desafio_id = d.id
        WHERE d.id = ?
        SQL);
    $st->execute([$usuarioId, $usuarioId, $desafioId, $desafioId]);
    $pts = $st->fetchColumn();
    return $pts === false ? null : max(0, (int) $pts);
}

/**
 * Clasificación de participantes aprobados: puntos de bandera (con descuento de pistas)
 * más los puntos del análisis evaluado, solo de desafíos publicados y resueltos.
 * Desempate: quien llegó antes a su último envío correcto.
 */
function clasificacion(PDO $pdo): array
{
    $filas = $pdo->query(<<<'SQL'
        SELECT u.id AS usuario_id, u.nickname,
               COALESCE(SUM(GREATEST(0, CAST(d.puntaje_bandera AS SIGNED) - COALESCE(c.costo, 0)) + COALESCE(a.pts, 0)), 0) AS puntos,
                 COALESCE(SUM(GREATEST(0, CAST(d.puntaje_bandera AS SIGNED) - COALESCE(c.costo, 0))), 0) AS puntos_bandera,
                 COALESCE(SUM(CASE WHEN d.id IS NOT NULL THEN COALESCE(a.pts, 0) END), 0) AS puntos_analisis,
               COUNT(d.id) AS resueltos,
               MAX(CASE WHEN d.id IS NOT NULL THEN r.resuelto_en END) AS ultimo
        FROM usuarios u
        LEFT JOIN (
            SELECT usuario_id, desafio_id, MIN(enviado_en) AS resuelto_en
            FROM envios WHERE correcta = 1 GROUP BY usuario_id, desafio_id
        ) r ON r.usuario_id = u.id
        LEFT JOIN desafios d ON d.id = r.desafio_id AND d.publicado = 1
        LEFT JOIN (
            SELECT r2.usuario_id, r2.desafio_id, SUM(p.costo) AS costo
            FROM (
                SELECT usuario_id, desafio_id, MIN(enviado_en) AS resuelto_en
                FROM envios WHERE correcta = 1 GROUP BY usuario_id, desafio_id
            ) r2
            JOIN pistas p ON p.desafio_id = r2.desafio_id
            JOIN pistas_usadas pu ON pu.pista_id = p.id AND pu.usuario_id = r2.usuario_id AND pu.abierta_en <= r2.resuelto_en
            GROUP BY r2.usuario_id, r2.desafio_id
        ) c ON c.usuario_id = r.usuario_id AND c.desafio_id = r.desafio_id
        LEFT JOIN (
            SELECT an.usuario_id, an.desafio_id, (ev.causa + ev.correccion + ev.evidencia + ev.claridad) AS pts
            FROM analisis an JOIN evaluaciones ev ON ev.analisis_id = an.id
        ) a ON a.usuario_id = r.usuario_id AND a.desafio_id = r.desafio_id
        WHERE u.rol = 'participante' AND u.estado = 'aprobado'
        GROUP BY u.id, u.nickname
        ORDER BY puntos DESC, ultimo ASC, u.nickname ASC
        SQL)->fetchAll();

    $puesto = 0;
    foreach ($filas as &$f) {
        $f['puesto'] = ++$puesto;
        $f['puntos'] = (int) $f['puntos'];
        $f['puntos_bandera'] = (int) $f['puntos_bandera'];
        $f['puntos_analisis'] = (int) $f['puntos_analisis'];
        $f['resueltos'] = (int) $f['resueltos'];
    }
    unset($f);
    return $filas;
}
