<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\Endereco;
use App\Domain\Pessoa;
use App\Service\PainelService;

function enderecoEm(string $cidade, string $uf): Endereco
{
    return new Endereco('01001000', 'Rua Um', '1', '', 'Centro', $cidade, $uf);
}

/**
 * O painel testado com o dublê de repositório e o relógio parado em
 * 9 de dezembro de 2026.
 */
function testePainel(): int
{
    $casos = 0;
    $dezembro = new RelogioFixo('2026-12-09');

    $vazio = (new PainelService(new PessoaRepositoryEmMemoria(), $dezembro))->resumo();
    afirmarIgual(
        [
            'total' => 0,
            'por_categoria' => [
                ['categoria' => 'cliente', 'total' => 0],
                ['categoria' => 'fornecedor', 'total' => 0],
                ['categoria' => 'funcionario', 'total' => 0],
            ],
            'por_estado' => [],
            'por_cidade' => [],
            'mes' => 12,
            'aniversariantes' => [],
        ],
        $vazio,
        'banco vazio: zeros, as três categorias e listas vazias',
    );
    $casos++;

    $repositorio = new PessoaRepositoryEmMemoria();
    $cpfs = ['11144477735', '52998224725', '12345678909', '39053344705', '86288366757', '71428793860'];
    $pessoas = [
        ['Zeca Prado', '1985-12-20', ['cliente'], enderecoEm('São Paulo', 'SP')],
        ['Ana Clara', '1997-12-09', ['cliente', 'funcionario'], enderecoEm('São Paulo', 'SP')],
        ['Bento Dias', '2026-12-01', ['fornecedor'], enderecoEm('Recife', 'PE')],
        ['Carla Nunes', '1990-12-20', ['cliente'], null],
        ['Dora Reis', '1979-11-30', ['funcionario'], enderecoEm('Campinas', 'SP')],
        ['Elis Vaz', null, [], null],
    ];

    foreach ($pessoas as $indice => [$nome, $nascimento, $categorias, $endereco]) {
        $repositorio->criar(new Pessoa(null, $nome, new Cpf($cpfs[$indice]), 'RG-1', 'Mãe', $nascimento, $categorias, $endereco));
    }

    $resumo = (new PainelService($repositorio, $dezembro))->resumo();

    afirmarIgual(6, $resumo['total'], 'o total conta todo mundo, inclusive cadastro antigo sem os campos novos');
    $casos++;
    afirmarIgual(
        [
            ['categoria' => 'cliente', 'total' => 3],
            ['categoria' => 'fornecedor', 'total' => 1],
            ['categoria' => 'funcionario', 'total' => 2],
        ],
        $resumo['por_categoria'],
        'quem tem duas categorias conta nas duas',
    );
    $casos++;
    afirmarIgual(
        [['uf' => 'SP', 'total' => 3], ['uf' => 'PE', 'total' => 1]],
        $resumo['por_estado'],
        'por estado, do maior para o menor, sem quem não tem endereço',
    );
    $casos++;
    afirmarIgual(
        [
            ['cidade' => 'São Paulo', 'uf' => 'SP', 'total' => 2],
            ['cidade' => 'Campinas', 'uf' => 'SP', 'total' => 1],
            ['cidade' => 'Recife', 'uf' => 'PE', 'total' => 1],
        ],
        $resumo['por_cidade'],
        'por cidade, com empate em ordem alfabética',
    );
    $casos++;
    afirmarIgual(12, $resumo['mes'], 'o mês vem do relógio');
    $casos++;
    afirmarIgual(
        [
            ['id' => 3, 'nome' => 'Bento Dias', 'dia' => 1, 'idade_que_completa' => 0],
            ['id' => 2, 'nome' => 'Ana Clara', 'dia' => 9, 'idade_que_completa' => 29],
            ['id' => 4, 'nome' => 'Carla Nunes', 'dia' => 20, 'idade_que_completa' => 36],
            ['id' => 1, 'nome' => 'Zeca Prado', 'dia' => 20, 'idade_que_completa' => 41],
        ],
        $resumo['aniversariantes'],
        'aniversariantes do mês por dia e nome, com a idade que completam no ano; quem faz hoje continua na lista',
    );
    $casos++;

    $novembro = (new PainelService($repositorio, new RelogioFixo('2026-11-02')))->resumo();
    afirmarIgual(
        [11, ['Dora Reis']],
        [$novembro['mes'], array_column($novembro['aniversariantes'], 'nome')],
        'em outro mês, outros aniversariantes',
    );
    $casos++;

    $bissexto = new PessoaRepositoryEmMemoria();
    $bissexto->criar(new Pessoa(null, 'Lia Pires', new Cpf('11144477735'), 'RG-1', 'Mãe', '2000-02-29', ['cliente']));
    $fevereiro = (new PainelService($bissexto, new RelogioFixo('2027-02-10')))->resumo();
    afirmarIgual(
        [['id' => 1, 'nome' => 'Lia Pires', 'dia' => 29, 'idade_que_completa' => 27]],
        $fevereiro['aniversariantes'],
        'quem nasceu em 29/02 aparece em fevereiro, mesmo em ano comum',
    );
    $casos++;

    $muitas = new PessoaRepositoryEmMemoria();

    for ($n = 0; $n < 12; $n++) {
        $base = sprintf('%09d', 100000000 + $n * 7919);
        $d1 = digitoDeCpf($base);
        $muitas->criar(new Pessoa(null, "Pessoa $n", new Cpf($base . $d1 . digitoDeCpf($base . $d1)), 'RG-1', 'Mãe', '1990-01-01', ['cliente'], enderecoEm(sprintf('Cidade %02d', $n), 'MG')));
    }

    $limitado = (new PainelService($muitas, $dezembro))->resumo();
    afirmarIgual(10, count($limitado['por_cidade']), 'por cidade traz só as dez maiores');
    $casos++;
    afirmarIgual([['uf' => 'MG', 'total' => 12]], $limitado['por_estado'], 'mas o estado conta todas');
    $casos++;

    return $casos;
}

function digitoDeCpf(string $base): int
{
    $soma = 0;
    $peso = strlen($base) + 1;

    for ($indice = 0; $indice < strlen($base); $indice++) {
        $soma += (int) $base[$indice] * ($peso - $indice);
    }

    $resto = $soma % 11;

    return $resto < 2 ? 0 : 11 - $resto;
}
