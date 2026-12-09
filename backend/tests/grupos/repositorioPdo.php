<?php

declare(strict_types=1);

use App\Domain\Contato;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Repository\PdoPessoaRepository;

/**
 * O que só o banco de verdade pode provar: nada órfão nas tabelas ligadas
 * a `pessoas` e gravação "tudo ou nada". O contrato fala da interface; aqui
 * olhamos as tabelas por baixo.
 */
function testeRepositorioPdo(): int
{
    $casos = 0;
    $pdo = bancoEmMemoria();
    $repositorio = new PdoPessoaRepository($pdo);
    $linhas = static fn (string $tabela): int => (int) $pdo->query("SELECT COUNT(*) FROM $tabela")->fetchColumn();

    $maria = $repositorio->criar(
        new Pessoa(null, 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima', '1990-05-12', ['cliente', 'funcionario'], null, [
            new Contato('telefone', '11988887777', true),
            new Contato('email', 'maria@exemplo.com', true),
        ]),
    );
    afirmarIgual(2, $linhas('contatos'), 'criar grava uma linha por contato');
    $casos++;
    afirmarIgual(2, $linhas('pessoa_categorias'), 'criar grava uma linha por categoria');
    $casos++;

    $repositorio->atualizar(
        new Pessoa((int) $maria->id(), 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima', '1990-05-12', ['fornecedor']),
    );
    afirmarIgual(
        ['fornecedor'],
        $pdo->query('SELECT categoria FROM pessoa_categorias')->fetchAll(PDO::FETCH_COLUMN),
        'atualizar substitui as categorias antigas, sem acumular',
    );
    $casos++;
    afirmarIgual(0, $linhas('contatos'), 'e atualizar sem contatos apaga os que havia');
    $casos++;

    $repositorio->atualizar(
        new Pessoa((int) $maria->id(), 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima', '1990-05-12', ['fornecedor'], null, [
            new Contato('telefone', '11988887777', true),
        ]),
    );

    $repositorio->remover((int) $maria->id());
    afirmarIgual(0, $linhas('pessoa_categorias'), 'remover a pessoa apaga as categorias dela');
    $casos++;
    afirmarIgual(0, $linhas('contatos'), 'e os contatos');
    $casos++;

    // Falha provocada no meio da gravação: a pessoa entra, as categorias não.
    $pdo->exec('DROP TABLE pessoa_categorias');
    $erro = capturar(static fn (): Pessoa => $repositorio->criar(
        new Pessoa(null, 'Zeca Prado', new Cpf('52998224725'), 'SP-1', 'Rita Prado', '1985-01-20', ['cliente']),
    ));
    afirmar('falha ao gravar as categorias sobe como erro', $erro instanceof PDOException, 'recebi ' . $erro::class);
    $casos++;
    afirmarIgual(0, $linhas('pessoas'), 'e a pessoa não fica gravada pela metade');
    $casos++;
    afirmarIgual(false, $pdo->inTransaction(), 'nem sobra transação aberta');
    $casos++;

    return $casos;
}
