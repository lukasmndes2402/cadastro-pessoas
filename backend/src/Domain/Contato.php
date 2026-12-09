<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Um telefone ou e-mail de uma pessoa. Objeto de valor imutável: chega aqui
 * já validado (telefone só com dígitos, e-mail em minúsculas).
 * Cada pessoa tem um contato principal de cada tipo que possuir.
 */
final class Contato
{
    public const TELEFONE = 'telefone';
    public const EMAIL = 'email';
    public const TIPOS = [self::TELEFONE, self::EMAIL];

    public function __construct(
        private readonly string $tipo,
        private readonly string $valor,
        private readonly bool $principal,
    ) {
    }

    /**
     * @param array{tipo: string, valor: string, principal: bool} $dados
     */
    public static function deArray(array $dados): self
    {
        return new self($dados['tipo'], $dados['valor'], $dados['principal']);
    }

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function principal(): bool
    {
        return $this->principal;
    }

    /**
     * @return array{tipo: string, valor: string, principal: bool}
     */
    public function paraArray(): array
    {
        return ['tipo' => $this->tipo, 'valor' => $this->valor, 'principal' => $this->principal];
    }
}
