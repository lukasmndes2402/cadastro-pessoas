<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * As 27 unidades da federação (26 estados e o Distrito Federal).
 */
final class Uf
{
    public const SIGLAS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    public static function existe(string $sigla): bool
    {
        return in_array($sigla, self::SIGLAS, true);
    }
}
