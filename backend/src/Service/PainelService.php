<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Pessoa;
use App\Domain\Relogio;
use App\Repository\PessoaRepository;

/**
 * Os números do painel. Não conhece HTTP nem SQL: pede as contagens ao
 * repositório e o mês corrente ao relógio.
 */
final class PainelService
{
    /** Quantas cidades aparecem em "por cidade". */
    private const CIDADES = 10;

    public function __construct(
        private readonly PessoaRepository $repository,
        private readonly Relogio $relogio,
    ) {
    }

    /**
     * @return array{
     *     total: int,
     *     por_categoria: list<array{categoria: string, total: int}>,
     *     por_estado: list<array{uf: string, total: int}>,
     *     por_cidade: list<array{cidade: string, uf: string, total: int}>,
     *     mes: int,
     *     aniversariantes: list<array{id: int|null, nome: string, dia: int, idade_que_completa: int}>
     * }
     */
    public function resumo(): array
    {
        $hoje = $this->relogio->hoje();
        $mes = (int) $hoje->format('n');
        $ano = (int) $hoje->format('Y');

        $porCategoria = [];

        foreach ($this->repository->totalPorCategoria() as $categoria => $total) {
            $porCategoria[] = ['categoria' => $categoria, 'total' => $total];
        }

        return [
            'total' => $this->repository->total(),
            'por_categoria' => $porCategoria,
            'por_estado' => $this->repository->totalPorEstado(),
            'por_cidade' => $this->repository->totalPorCidade(self::CIDADES),
            'mes' => $mes,
            'aniversariantes' => array_map(
                // AAAA-MM-DD: o ano são os 4 primeiros caracteres, o dia os 2 últimos.
                static fn (Pessoa $pessoa): array => [
                    'id' => $pessoa->id(),
                    'nome' => $pessoa->nome(),
                    'dia' => (int) substr((string) $pessoa->dataNascimento(), 8, 2),
                    'idade_que_completa' => $ano - (int) substr((string) $pessoa->dataNascimento(), 0, 4),
                ],
                $this->repository->aniversariantesDoMes($mes),
            ),
        ];
    }
}
