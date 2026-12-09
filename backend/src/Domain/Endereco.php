<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Endereço de uma pessoa. Objeto de valor imutável: chega aqui já validado
 * (CEP com 8 dígitos, UF em maiúsculas).
 */
final class Endereco
{
    public function __construct(
        private readonly string $cep,
        private readonly string $logradouro,
        private readonly string $numero,
        private readonly string $complemento,
        private readonly string $bairro,
        private readonly string $cidade,
        private readonly string $uf,
    ) {
    }

    /**
     * @param array<string, string> $dados as sete chaves de paraArray()
     */
    public static function deArray(array $dados): self
    {
        return new self(
            $dados['cep'],
            $dados['logradouro'],
            $dados['numero'],
            $dados['complemento'],
            $dados['bairro'],
            $dados['cidade'],
            $dados['uf'],
        );
    }

    public function cep(): string
    {
        return $this->cep;
    }

    public function logradouro(): string
    {
        return $this->logradouro;
    }

    public function numero(): string
    {
        return $this->numero;
    }

    public function complemento(): string
    {
        return $this->complemento;
    }

    public function bairro(): string
    {
        return $this->bairro;
    }

    public function cidade(): string
    {
        return $this->cidade;
    }

    public function uf(): string
    {
        return $this->uf;
    }

    /**
     * @return array{cep: string, logradouro: string, numero: string, complemento: string, bairro: string, cidade: string, uf: string}
     */
    public function paraArray(): array
    {
        return [
            'cep' => $this->cep,
            'logradouro' => $this->logradouro,
            'numero' => $this->numero,
            'complemento' => $this->complemento,
            'bairro' => $this->bairro,
            'cidade' => $this->cidade,
            'uf' => $this->uf,
        ];
    }
}
