<?php
declare(strict_types=1);

/** Máximos de la rúbrica común por dificultad (1 = ★, 2 = ★★). Su suma es el puntaje del análisis (70 o 100). */
function rubrica_maximos(int $dificultad): array
{
    return $dificultad === 2
        ? ['causa' => 30, 'correccion' => 35, 'evidencia' => 20, 'claridad' => 15]
        : ['causa' => 20, 'correccion' => 25, 'evidencia' => 15, 'claridad' => 10];
}

function rubrica_etiquetas(): array
{
    return ['causa' => 'Causa', 'correccion' => 'Corrección', 'evidencia' => 'Evidencia', 'claridad' => 'Claridad'];
}

/** logrado = máximo; parcial = mitad redondeada hacia abajo; no_logrado = 0. null si el nivel no es válido. */
function puntos_por_nivel(int $max, string $nivel): ?int
{
    return match ($nivel) {
        'logrado' => $max,
        'parcial' => intdiv($max, 2),
        'no_logrado' => 0,
        default => null,
    };
}

function nivel_por_puntos(int $max, int $puntos): string
{
    if ($puntos >= $max) {
        return 'logrado';
    }
    return $puntos > 0 ? 'parcial' : 'no_logrado';
}
