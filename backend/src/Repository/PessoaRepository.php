<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Pessoa;

/**
 * Contrato de persistência. O serviço depende desta abstração,
 * permitindo trocar SQLite por MySQL sem alterar as regras de negócio.
 */
interface PessoaRepository
{
    /**
     * Ordenados por nome, sem diferenciar maiúsculas.
     *
     * @param string|null $categoria quando informada, só quem tem essa categoria
     * @return Pessoa[]
     */
    public function todos(?string $categoria = null): array;

    public function buscar(int $id): ?Pessoa;

    public function buscarPorCpf(string $cpf): ?Pessoa;

    public function criar(Pessoa $pessoa): Pessoa;

    /**
     * @return bool true quando o registro existia e foi alterado
     */
    public function atualizar(Pessoa $pessoa): bool;

    /**
     * @return bool true quando o registro existia e foi removido
     */
    public function remover(int $id): bool;

    // --- Contagens do painel ------------------------------------------------

    public function total(): int;

    /**
     * Sempre as três categorias, na ordem canônica, mesmo com zero.
     * Quem tem duas categorias conta nas duas.
     *
     * @return array<string, int>
     */
    public function totalPorCategoria(): array;

    /**
     * Do maior para o menor; empate em ordem de UF. Só quem tem endereço.
     *
     * @return list<array{uf: string, total: int}>
     */
    public function totalPorEstado(): array;

    /**
     * Do maior para o menor; empate por cidade e depois UF. Cidades de mesmo
     * nome em estados diferentes contam separadas.
     *
     * @return list<array{cidade: string, uf: string, total: int}>
     */
    public function totalPorCidade(int $limite): array;

    /**
     * Quem nasceu no mês (1 a 12), por dia e, no mesmo dia, por nome.
     *
     * @return Pessoa[]
     */
    public function aniversariantesDoMes(int $mes): array;
}
