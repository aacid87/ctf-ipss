<?php
/**
 * Validación de banderas (HMAC-SHA256, DM-24).
 * La bandera se normaliza igual al cargarla (cli/cargar_bandera.php) que al
 * validarla aquí, porque el catálogo define todas las banderas en minúsculas (D3).
 */

function normalizar_bandera(string $valor): string
{
    return strtolower(trim($valor));
}

function calcular_hmac_bandera(string $valor, string $secreto): string
{
    return hash_hmac('sha256', normalizar_bandera($valor), $secreto);
}

function bandera_es_correcta(string $valor_enviado, string $hmac_guardado, string $secreto): bool
{
    $calculado = calcular_hmac_bandera($valor_enviado, $secreto);
    return hash_equals($hmac_guardado, $calculado);
}

/** Cuenta los envíos de este usuario a este desafío en la ventana de minutos dada. */
function limite_alcanzado(PDO $pdo, int $usuario_id, int $desafio_id, int $limite, int $ventana_min): bool
{
    $sql = 'SELECT COUNT(*) FROM envios
            WHERE usuario_id = :usuario_id AND desafio_id = :desafio_id
              AND enviado_en >= (NOW() - INTERVAL :ventana MINUTE)';
    $st = $pdo->prepare($sql);
    $st->bindValue(':usuario_id', $usuario_id, PDO::PARAM_INT);
    $st->bindValue(':desafio_id', $desafio_id, PDO::PARAM_INT);
    $st->bindValue(':ventana', $ventana_min, PDO::PARAM_INT);
    $st->execute();
    return (int) $st->fetchColumn() >= $limite;
}

/** Lee un valor de la tabla configuracion, con un valor por defecto si no existe. */
function obtener_configuracion(PDO $pdo, string $clave, $defecto = null)
{
    $st = $pdo->prepare('SELECT valor FROM configuracion WHERE clave = :clave');
    $st->execute([':clave' => $clave]);
    $valor = $st->fetchColumn();
    return $valor !== false ? $valor : $defecto;
}
