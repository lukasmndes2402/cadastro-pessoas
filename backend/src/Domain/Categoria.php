<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * As categorias de uma pessoa. Uma pessoa pode ter mais de uma.
 * A ordem dos casos é a ordem em que elas aparecem em toda resposta.
 */
enum Categoria: string
{
    case Cliente = 'cliente';
    case Fornecedor = 'fornecedor';
    case Funcionario = 'funcionario';

    /**
     * @return string[]
     */
    public static function valores(): array
    {
        return array_map(static fn (self $categoria): string => $categoria->value, self::cases());
    }

    public static function existe(mixed $valor): bool
    {
        return is_string($valor) && self::tryFrom($valor) !== null;
    }

    /**
     * Tira as repetidas e põe na ordem canônica.
     *
     * @param string[] $valores
     * @return string[]
     */
    public static function normalizar(array $valores): array
    {
        return array_values(array_filter(
            self::valores(),
            static fn (string $categoria): bool => in_array($categoria, $valores, true),
        ));
    }
}
