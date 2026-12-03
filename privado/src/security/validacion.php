<?php
declare(strict_types=1);

function nickname_valido(string $n): bool
{
    return preg_match('/^[A-Za-z0-9_-]{3,20}\z/', $n) === 1;
}
