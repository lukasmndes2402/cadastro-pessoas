<?php

declare(strict_types=1);

use App\Domain\Contato;
use App\Domain\Cpf;
use App\Domain\Endereco;
use App\Domain\Pessoa;
use App\Repository\PessoaRepository;

/**
 * O contrato de PessoaRepository, escrito uma vez e rodado contra as duas
 * implementações: PdoPessoaRepository (SQLite) e PessoaRepositoryEmMemoria.
 *
 * $onde entra no prefixo de cada asserção porque um dublê que mente sozinho
 * não prova nada: quando um caso falha, a mensagem diz qual lado quebrou.
 * O contrato é o da interface, não o do SQLite — por isso nada aqui fala de
 * INSERT, lastInsertId ou rowCount.
 */
function contrato(PessoaRepository $repositorio, string $onde): int
{
    $casos = 0;

    afirmarIgual([], $repositorio->todos(), "[$onde] a coleção começa vazia");
    $casos++;
    afirmarIgual(
        [0, ['cliente' => 0, 'fornecedor' => 0, 'funcionario' => 0], [], [], []],
        [
            $repositorio->total(),
            $repositorio->totalPorCategoria(),
            $repositorio->totalPorEstado(),
            $repositorio->totalPorCidade(10),
            $repositorio->aniversariantesDoMes(12),
        ],
        "[$onde] as contagens do painel começam zeradas",
    );
    $casos++;

    $maria = $repositorio->criar(
        new Pessoa(null, 'Maria da Silva', new Cpf('111.444.777-35'), 'MG-1234', 'Ana Lima'),
    );

    afirmar("[$onde] criar devolve a pessoa com o id gravado", $maria->id() !== null);
    $casos++;
    afirmarIgual(
        ['Maria da Silva', '11144477735', 'MG-1234', 'Ana Lima'],
        [$maria->nome(), $maria->cpf()->digitos(), $maria->rg(), $maria->nomeGenitora()],
        "[$onde] criar devolve os quatro campos inteiros",
    );
    $casos++;

    $lida = $repositorio->buscar((int) $maria->id());
    afirmar(
        "[$onde] buscar devolve a pessoa gravada",
        $lida instanceof Pessoa && $lida->nome() === 'Maria da Silva',
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscar(99), "[$onde] buscar de id ausente devolve null");
    $casos++;
    afirmarIgual(
        (int) $maria->id(),
        $repositorio->buscarPorCpf('11144477735')?->id(),
        "[$onde] buscarPorCpf acha pelo CPF só com dígitos",
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscarPorCpf('52998224725'), "[$onde] buscarPorCpf de CPF ausente devolve null");
    $casos++;

    $repositorio->criar(new Pessoa(null, 'Zeca Prado', new Cpf('52998224725'), 'SP-1', 'Rita Prado'));
    $repositorio->criar(new Pessoa(null, 'ana Clara', new Cpf('12345678909'), 'RJ-2', 'Bia Clara'));

    afirmarIgual(
        ['ana Clara', 'Maria da Silva', 'Zeca Prado'],
        array_map(static fn (Pessoa $pessoa): string => $pessoa->nome(), $repositorio->todos()),
        "[$onde] todos ordena por nome sem diferenciar maiúsculas",
    );
    $casos++;
    afirmar("[$onde] todos devolve Pessoa, não array", $repositorio->todos()[0] instanceof Pessoa);
    $casos++;

    $alterada = new Pessoa((int) $maria->id(), 'Maria Santos', new Cpf('11144477735'), 'MG-1', 'Ana Lima');
    afirmarIgual(true, $repositorio->atualizar($alterada), "[$onde] atualizar de id existente devolve true");
    $casos++;
    afirmarIgual(
        'Maria Santos',
        $repositorio->buscar((int) $maria->id())?->nome(),
        "[$onde] e a alteração fica gravada",
    );
    $casos++;

    afirmarIgual(false, $repositorio->atualizar(
        new Pessoa(99, 'Fantasma', new Cpf('39053344705'), 'X-1', 'Y'),
    ), "[$onde] atualizar de id ausente devolve false");
    $casos++;
    afirmarIgual(3, count($repositorio->todos()), "[$onde] e atualizar de id ausente não cria ninguém");
    $casos++;

    afirmarIgual(true, $repositorio->remover((int) $maria->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(null, $repositorio->buscar((int) $maria->id()), "[$onde] e a pessoa some");
    $casos++;
    afirmarIgual(false, $repositorio->remover((int) $maria->id()), "[$onde] remover repetido devolve false");
    $casos++;

    $comData = $repositorio->criar(
        new Pessoa(null, 'Bento Dias', new Cpf('39053344705'), 'BA-7', 'Lia Dias', '1990-05-12'),
    );
    afirmarIgual(
        '1990-05-12',
        $repositorio->buscar((int) $comData->id())?->dataNascimento(),
        "[$onde] a data de nascimento vai e volta inteira",
    );
    $casos++;
    afirmarIgual(
        null,
        $repositorio->buscarPorCpf('52998224725')?->dataNascimento(),
        "[$onde] quem foi gravado sem data continua sem data",
    );
    $casos++;
    $repositorio->atualizar(
        new Pessoa((int) $comData->id(), 'Bento Dias', new Cpf('39053344705'), 'BA-7', 'Lia Dias', '1991-06-13'),
    );
    afirmarIgual(
        '1991-06-13',
        $repositorio->buscar((int) $comData->id())?->dataNascimento(),
        "[$onde] atualizar troca a data de nascimento",
    );
    $casos++;

    // Neste ponto: Zeca Prado, ana Clara (sem categoria) e Bento Dias.
    $carla = $repositorio->criar(
        new Pessoa(null, 'Carla Nunes', new Cpf('86288366757'), 'PE-3', 'Eva Nunes', '1988-03-02', ['cliente', 'funcionario']),
    );
    afirmarIgual(
        ['cliente', 'funcionario'],
        $repositorio->buscar((int) $carla->id())?->categorias(),
        "[$onde] as categorias vão e voltam",
    );
    $casos++;
    afirmarIgual([], $repositorio->buscarPorCpf('52998224725')?->categorias(), "[$onde] quem não tem categoria devolve lista vazia");
    $casos++;

    $repositorio->atualizar(
        new Pessoa((int) $comData->id(), 'Bento Dias', new Cpf('39053344705'), 'BA-7', 'Lia Dias', '1991-06-13', ['funcionario']),
    );
    $nomes = static fn (array $pessoas): array => array_map(static fn (Pessoa $pessoa): string => $pessoa->nome(), $pessoas);

    afirmarIgual(['Bento Dias', 'Carla Nunes'], $nomes($repositorio->todos('funcionario')), "[$onde] todos(categoria) filtra e mantém a ordem por nome");
    $casos++;
    afirmarIgual(['Carla Nunes'], $nomes($repositorio->todos('cliente')), "[$onde] cada categoria traz só os seus");
    $casos++;
    afirmarIgual([], $repositorio->todos('fornecedor'), "[$onde] categoria sem ninguém devolve lista vazia");
    $casos++;
    afirmarIgual(4, count($repositorio->todos()), "[$onde] sem filtro vêm todos, com ou sem categoria");
    $casos++;
    afirmarIgual(
        ['cliente', 'funcionario'],
        $repositorio->todos('cliente')[0]->categorias(),
        "[$onde] a pessoa filtrada vem com todas as categorias dela, não só a do filtro",
    );
    $casos++;

    $repositorio->atualizar(
        new Pessoa((int) $carla->id(), 'Carla Nunes', new Cpf('86288366757'), 'PE-3', 'Eva Nunes', '1988-03-02', ['fornecedor']),
    );
    afirmarIgual(
        [[], ['Carla Nunes']],
        [$repositorio->todos('cliente'), $nomes($repositorio->todos('fornecedor'))],
        "[$onde] atualizar troca as categorias: a antiga some do filtro",
    );
    $casos++;

    $se = new Endereco('01001000', 'Praça da Sé', '100', 'lado ímpar', 'Sé', 'São Paulo', 'SP');
    $dora = $repositorio->criar(
        new Pessoa(null, 'Dora Reis', new Cpf('71428793860'), 'SP-9', 'Lea Reis', '1979-11-30', ['cliente'], $se),
    );
    afirmarIgual(
        $se->paraArray(),
        $repositorio->buscar((int) $dora->id())?->endereco()?->paraArray(),
        "[$onde] o endereço vai e volta inteiro",
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscar((int) $carla->id())?->endereco(), "[$onde] quem não tem endereço devolve null");
    $casos++;
    afirmarIgual(
        'São Paulo',
        $repositorio->todos('cliente')[0]->endereco()?->cidade(),
        "[$onde] a lista também traz o endereço",
    );
    $casos++;

    $repositorio->atualizar(
        new Pessoa((int) $dora->id(), 'Dora Reis', new Cpf('71428793860'), 'SP-9', 'Lea Reis', '1979-11-30', ['cliente'], null),
    );
    afirmarIgual(null, $repositorio->buscar((int) $dora->id())?->endereco(), "[$onde] atualizar sem endereço apaga o que havia");
    $casos++;

    $contatosDe = static fn (?Pessoa $pessoa): array => array_map(
        static fn (Contato $contato): array => $contato->paraArray(),
        $pessoa?->contatos() ?? [],
    );
    $elis = $repositorio->criar(new Pessoa(
        null,
        'Elis Vaz',
        new Cpf('15350946056'),
        'RS-4',
        'Ivone Vaz',
        '1995-08-21',
        ['fornecedor'],
        null,
        [
            new Contato('telefone', '51988887777', false),
            new Contato('email', 'elis@exemplo.com', true),
            new Contato('telefone', '5133334444', true),
        ],
    ));
    afirmarIgual(
        [
            ['tipo' => 'telefone', 'valor' => '51988887777', 'principal' => false],
            ['tipo' => 'email', 'valor' => 'elis@exemplo.com', 'principal' => true],
            ['tipo' => 'telefone', 'valor' => '5133334444', 'principal' => true],
        ],
        $contatosDe($repositorio->buscar((int) $elis->id())),
        "[$onde] os contatos vão e voltam na ordem informada, com o principal",
    );
    $casos++;
    afirmarIgual([], $contatosDe($repositorio->buscar((int) $dora->id())), "[$onde] quem não tem contato devolve lista vazia");
    $casos++;
    afirmarIgual(
        3,
        count($repositorio->todos('fornecedor')[1]->contatos()),
        "[$onde] a lista também traz os contatos",
    );
    $casos++;

    $repositorio->atualizar(new Pessoa(
        (int) $elis->id(),
        'Elis Vaz',
        new Cpf('15350946056'),
        'RS-4',
        'Ivone Vaz',
        '1995-08-21',
        ['fornecedor'],
        null,
        [new Contato('email', 'nova@exemplo.com', true)],
    ));
    afirmarIgual(
        [['tipo' => 'email', 'valor' => 'nova@exemplo.com', 'principal' => true]],
        $contatosDe($repositorio->buscar((int) $elis->id())),
        "[$onde] atualizar substitui os contatos antigos pelos novos",
    );
    $casos++;

    // Estado neste ponto (6 pessoas):
    //   Zeca Prado   sem data, sem categoria, sem endereço (como um cadastro antigo)
    //   ana Clara    idem
    //   Bento Dias   13/06/1991, funcionario
    //   Carla Nunes  02/03/1988, fornecedor
    //   Dora Reis    30/11/1979, cliente
    //   Elis Vaz     21/08/1995, fornecedor
    $em = static fn (string $cidade, string $uf): Endereco => new Endereco('01001000', 'Rua Um', '1', '', 'Centro', $cidade, $uf);
    $regravar = static function (Pessoa $pessoa, ?string $nascimento, array $categorias, ?Endereco $endereco) use ($repositorio): void {
        $repositorio->atualizar(new Pessoa(
            (int) $pessoa->id(),
            $pessoa->nome(),
            $pessoa->cpf(),
            $pessoa->rg(),
            $pessoa->nomeGenitora(),
            $nascimento,
            $categorias,
            $endereco,
        ));
    };
    $regravar($comData, '1991-06-13', ['funcionario', 'cliente'], $em('Santos', 'SP'));
    $regravar($carla, '1988-06-02', ['fornecedor'], $em('Bonito', 'MS'));
    $regravar($dora, '1979-06-13', ['cliente'], $em('Bonito', 'PE'));
    $regravar($elis, '1995-08-21', ['fornecedor'], $em('Santos', 'SP'));

    afirmarIgual(6, $repositorio->total(), "[$onde] total conta todo mundo, com ou sem os campos novos");
    $casos++;
    afirmarIgual(
        ['cliente' => 2, 'fornecedor' => 2, 'funcionario' => 1],
        $repositorio->totalPorCategoria(),
        "[$onde] totalPorCategoria conta quem tem duas categorias nas duas",
    );
    $casos++;
    afirmarIgual(
        [['uf' => 'SP', 'total' => 2], ['uf' => 'MS', 'total' => 1], ['uf' => 'PE', 'total' => 1]],
        $repositorio->totalPorEstado(),
        "[$onde] totalPorEstado: maior primeiro, empate por UF, sem quem não tem endereço",
    );
    $casos++;
    afirmarIgual(
        [
            ['cidade' => 'Santos', 'uf' => 'SP', 'total' => 2],
            ['cidade' => 'Bonito', 'uf' => 'MS', 'total' => 1],
            ['cidade' => 'Bonito', 'uf' => 'PE', 'total' => 1],
        ],
        $repositorio->totalPorCidade(10),
        "[$onde] totalPorCidade: cidades de mesmo nome em estados diferentes contam separadas",
    );
    $casos++;
    afirmarIgual(
        [['cidade' => 'Santos', 'uf' => 'SP', 'total' => 2], ['cidade' => 'Bonito', 'uf' => 'MS', 'total' => 1]],
        $repositorio->totalPorCidade(2),
        "[$onde] totalPorCidade respeita o limite",
    );
    $casos++;
    afirmarIgual(
        ['Carla Nunes', 'Bento Dias', 'Dora Reis'],
        $nomes($repositorio->aniversariantesDoMes(6)),
        "[$onde] aniversariantesDoMes: por dia e, no mesmo dia, por nome",
    );
    $casos++;
    afirmarIgual(
        [['Elis Vaz'], []],
        [$nomes($repositorio->aniversariantesDoMes(8)), $repositorio->aniversariantesDoMes(1)],
        "[$onde] cada mês traz só os seus, e quem não tem data nunca aparece",
    );
    $casos++;

    $erro = capturar(static fn (): Pessoa => $repositorio->criar(
        new Pessoa(null, 'Outra Maria', new Cpf('52998224725'), 'MG-9', 'Ana Lima'),
    ));
    afirmar(
        "[$onde] criar com CPF repetido recusa em vez de sobrescrever",
        $erro instanceof PDOException,
        'recebi ' . $erro::class,
    );
    $casos++;

    return $casos;
}
