<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Contato;
use App\Domain\Pessoa;
use DateTimeImmutable;

/**
 * Converte a entidade no contrato JSON da API.
 * Fica na camada HTTP para que o domínio não conheça o formato de resposta.
 */
final class PessoaPresenter
{
    /**
     * @param DateTimeImmutable $hoje dia usado para calcular a idade
     * @return array<string, mixed>
     */
    public static function toArray(Pessoa $pessoa, DateTimeImmutable $hoje): array
    {
        return [
            'id' => $pessoa->id(),
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
            'data_nascimento' => $pessoa->dataNascimento(),
            'idade' => $pessoa->idadeEm($hoje),
            'endereco' => $pessoa->endereco()?->paraArray(),
            'contatos' => array_map(
                static fn (Contato $contato): array => $contato->paraArray(),
                $pessoa->contatos(),
            ),
            'categorias' => $pessoa->categorias(),
        ];
    }
}
