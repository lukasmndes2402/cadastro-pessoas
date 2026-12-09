<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Entidade de domínio: não conhece HTTP nem banco de dados.
 */
final class Pessoa
{
    /** @var string[] valores de Categoria, sem repetição, na ordem canônica */
    private readonly array $categorias;

    /** @var list<Contato> */
    private readonly array $contatos;

    /**
     * @param string[] $categorias
     * @param Contato[] $contatos
     */
    public function __construct(
        private readonly ?int $id,
        private readonly string $nome,
        private readonly Cpf $cpf,
        private readonly string $rg,
        private readonly string $nomeGenitora,
        private readonly ?string $dataNascimento = null,
        array $categorias = [],
        private readonly ?Endereco $endereco = null,
        array $contatos = [],
    ) {
        $this->categorias = Categoria::normalizar($categorias);
        $this->contatos = array_values($contatos);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function cpf(): Cpf
    {
        return $this->cpf;
    }

    public function rg(): string
    {
        return $this->rg;
    }

    public function nomeGenitora(): string
    {
        return $this->nomeGenitora;
    }

    /** Data de nascimento em AAAA-MM-DD, ou null em cadastros antigos. */
    public function dataNascimento(): ?string
    {
        return $this->dataNascimento;
    }

    /**
     * @return string[]
     */
    public function categorias(): array
    {
        return $this->categorias;
    }

    public function endereco(): ?Endereco
    {
        return $this->endereco;
    }

    /**
     * Na ordem em que foram informados.
     *
     * @return list<Contato>
     */
    public function contatos(): array
    {
        return $this->contatos;
    }

    /**
     * Idade em anos completos no dia informado. Não é guardada: muda sozinha
     * a cada aniversário. Quem nasceu em 29/02 vira em 1º/03 nos anos comuns.
     */
    public function idadeEm(DateTimeImmutable $hoje): ?int
    {
        if ($this->dataNascimento === null) {
            return null;
        }

        $nascimento = new DateTimeImmutable($this->dataNascimento . ' 00:00:00');

        return $nascimento > $hoje ? null : $nascimento->diff($hoje)->y;
    }

    /**
     * Devolve uma cópia com o identificador atribuído pela persistência.
     * Mantém a entidade imutável, sem expor setter.
     */
    public function comId(int $id): self
    {
        return new self($id, $this->nome, $this->cpf, $this->rg, $this->nomeGenitora, $this->dataNascimento, $this->categorias, $this->endereco, $this->contatos);
    }
}
