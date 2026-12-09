<?php

declare(strict_types=1);

/**
 * Casos de CRUD pela API: cada teste cria a própria pessoa com CPF inédito e
 * apaga no fim, para que a ordem não importe e o banco possa ter dados.
 */

function testeHealth(): int
{
    $resposta = api('GET', '/health');

    afirmarIgual(200, $resposta['status'], 'health responde 200');
    afirmarIgual(['status' => 'ok'], corpo($resposta), 'e informa que está de pé');

    return 2;
}

function testeLista(): int
{
    $resposta = api('GET', '/pessoas');
    $dados = corpo($resposta);

    afirmarIgual(200, $resposta['status'], 'a lista responde 200');
    afirmar('data é uma lista', is_array($dados['data'] ?? null));
    afirmarIgual(count($dados['data']), $dados['meta']['total'] ?? -1, 'meta.total conta a lista');

    return 3;
}

function testeCriar(): int
{
    $dados = pessoa();
    $resposta = api('POST', '/pessoas', $dados);
    $criada = corpo($resposta)['data'] ?? [];

    afirmarIgual(201, $resposta['status'], 'criar responde 201');
    afirmarIgual(
        '/pessoas/' . ($criada['id'] ?? ''),
        $resposta['cabecalhos']['location'] ?? '',
        'com Location do recurso',
    );
    afirmar('devolve o id inteiro', is_int($criada['id'] ?? null));
    afirmarIgual(
        preg_replace('/\D+/', '', (string) $dados['cpf']),
        $criada['cpf'] ?? '',
        'e o CPF só com dígitos',
    );
    afirmarIgual($dados['nome'], $criada['nome'] ?? '', 'com o nome gravado');
    afirmarIgual('1990-05-12', $criada['data_nascimento'] ?? '', 'a data de nascimento em AAAA-MM-DD');
    afirmar(
        'e a idade calculada, coerente com quem nasceu em 1990',
        is_int($criada['idade'] ?? null) && $criada['idade'] >= 36,
    );

    afirmarIgual(['cliente'], $criada['categorias'] ?? null, 'e as categorias');

    apagar((int) ($criada['id'] ?? 0));

    return 8;
}

function testeCriarInvalido(): int
{
    $resposta = api('POST', '/pessoas', ['nome' => '', 'cpf' => '123', 'rg' => '', 'nome_genitora' => '']);
    $erro = corpo($resposta)['error'] ?? [];

    afirmarIgual(422, $resposta['status'], 'dados inválidos respondem 422');
    afirmarIgual('validation_error', $erro['code'] ?? '', 'com code validation_error');
    afirmarIgual(
        ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'categorias'],
        array_keys($erro['fields'] ?? []),
        'e um erro por campo',
    );

    return 3;
}

function testeCpfRepetido(): int
{
    $dados = pessoa();
    $id = cadastrar($dados);

    $repetido = api('POST', '/pessoas', pessoa(['cpf' => $dados['cpf']]));
    $campos = corpo($repetido)['error']['fields'] ?? [];

    afirmarIgual(422, $repetido['status'], 'CPF repetido responde 422');
    afirmarIgual(
        'Já existe uma pessoa cadastrada com este CPF.',
        $campos['cpf'] ?? '',
        'com a mensagem no campo cpf',
    );

    $lista = corpo(api('GET', '/pessoas'))['data'] ?? [];
    $cpf = preg_replace('/\D+/', '', (string) $dados['cpf']);
    $mesmoCpf = array_filter($lista, static fn (array $item): bool => ($item['cpf'] ?? '') === $cpf);
    afirmarIgual(1, count($mesmoCpf), 'e só existe uma pessoa com esse CPF');

    apagar($id);

    return 3;
}

function testeBuscar(): int
{
    $dados = pessoa();
    $id = cadastrar($dados);

    $encontrada = api('GET', '/pessoas/' . $id);
    $ausente = api('GET', '/pessoas/999999');

    afirmarIgual(200, $encontrada['status'], 'buscar responde 200');
    afirmarIgual($dados['nome'], corpo($encontrada)['data']['nome'] ?? '', 'com a pessoa certa');
    afirmarIgual(404, $ausente['status'], 'id ausente responde 404');
    afirmarIgual('not_found', corpo($ausente)['error']['code'] ?? '', 'com code not_found');

    apagar($id);

    return 4;
}

function testeAtualizar(): int
{
    $dados = pessoa();
    $id = cadastrar($dados);

    $alterada = api('PUT', '/pessoas/' . $id, pessoa(['nome' => 'Maria Santos', 'cpf' => $dados['cpf']]));
    $repetida = api('PUT', '/pessoas/999999', pessoa());

    afirmarIgual(200, $alterada['status'], 'atualizar responde 200');
    afirmarIgual('Maria Santos', corpo($alterada)['data']['nome'] ?? '', 'devolve o estado novo');
    afirmarIgual(
        'Maria Santos',
        corpo(api('GET', '/pessoas/' . $id))['data']['nome'] ?? '',
        'e a alteração fica gravada',
    );
    afirmarIgual(404, $repetida['status'], 'atualizar id ausente responde 404');

    apagar($id);

    return 4;
}

function testeRemover(): int
{
    $id = cadastrar(pessoa());

    $removida = api('DELETE', '/pessoas/' . $id);
    $depois = api('GET', '/pessoas/' . $id);

    afirmarIgual(204, $removida['status'], 'remover responde 204');
    afirmarIgual('', $removida['corpo'], 'sem corpo');
    afirmarIgual(404, $depois['status'], 'e a pessoa some');

    return 3;
}

function testeEnderecoPelaApi(): int
{
    $endereco = [
        'cep' => '01001-000',
        'logradouro' => 'Praça da Sé',
        'numero' => '100',
        'complemento' => '',
        'bairro' => 'Sé',
        'cidade' => 'São Paulo',
        'uf' => 'sp',
    ];

    $resposta = api('POST', '/pessoas', pessoa(['endereco' => $endereco]));
    $criada = corpo($resposta)['data'] ?? [];
    $id = (int) ($criada['id'] ?? 0);

    afirmarIgual(201, $resposta['status'], 'criar com endereço responde 201');
    afirmarIgual(
        array_merge($endereco, ['cep' => '01001000', 'uf' => 'SP']),
        $criada['endereco'] ?? null,
        'devolve o endereço com CEP só em dígitos e UF em maiúsculas',
    );
    afirmarIgual(
        'São Paulo',
        corpo(api('GET', '/pessoas/' . $id))['data']['endereco']['cidade'] ?? '',
        'e o endereço fica gravado',
    );

    $semEndereco = cadastrar(pessoa());
    afirmar(
        'quem não informa endereço sai com endereco null',
        array_key_exists('endereco', corpo(api('GET', '/pessoas/' . $semEndereco))['data'] ?? [])
            && corpo(api('GET', '/pessoas/' . $semEndereco))['data']['endereco'] === null,
    );

    $pelaMetade = api('POST', '/pessoas', pessoa(['endereco' => ['cep' => '01001-000', 'cidade' => 'São Paulo']]));
    afirmarIgual(422, $pelaMetade['status'], 'endereço pela metade responde 422');
    afirmarIgual(
        ['endereco.logradouro', 'endereco.numero', 'endereco.bairro', 'endereco.uf'],
        array_keys(corpo($pelaMetade)['error']['fields'] ?? []),
        'apontando cada campo que falta',
    );

    $limpo = api('PUT', '/pessoas/' . $id, pessoa(['cpf' => $criada['cpf'] ?? '', 'endereco' => null]));
    afirmarIgual(200, $limpo['status'], 'atualizar sem endereço responde 200');
    afirmar('e apaga o endereço', (corpo($limpo)['data'] ?? ['endereco' => 'x'])['endereco'] === null);

    apagar($id);
    apagar($semEndereco);

    return 8;
}

function testeContatosPelaApi(): int
{
    $contatos = [
        ['tipo' => 'telefone', 'valor' => '(11) 98888-7777', 'principal' => true],
        ['tipo' => 'telefone', 'valor' => '11 3888-7777', 'principal' => false],
        ['tipo' => 'email', 'valor' => 'Maria@Exemplo.com', 'principal' => true],
    ];

    $resposta = api('POST', '/pessoas', pessoa(['contatos' => $contatos]));
    $criada = corpo($resposta)['data'] ?? [];
    $id = (int) ($criada['id'] ?? 0);
    $esperados = [
        ['tipo' => 'telefone', 'valor' => '11988887777', 'principal' => true],
        ['tipo' => 'telefone', 'valor' => '1138887777', 'principal' => false],
        ['tipo' => 'email', 'valor' => 'maria@exemplo.com', 'principal' => true],
    ];

    afirmarIgual(201, $resposta['status'], 'criar com contatos responde 201');
    afirmarIgual($esperados, $criada['contatos'] ?? null, 'devolve os contatos normalizados, com principal booleano');
    afirmarIgual(
        $esperados,
        corpo(api('GET', '/pessoas/' . $id))['data']['contatos'] ?? null,
        'e os contatos ficam gravados',
    );

    $semContato = cadastrar(pessoa());
    afirmarIgual(
        [],
        corpo(api('GET', '/pessoas/' . $semContato))['data']['contatos'] ?? null,
        'quem não informa contatos sai com lista vazia',
    );

    $semPrincipal = api('POST', '/pessoas', pessoa(['contatos' => [['tipo' => 'email', 'valor' => 'x@exemplo.com', 'principal' => false]]]));
    afirmarIgual(422, $semPrincipal['status'], 'contato sem principal responde 422');
    afirmarIgual(
        ['contatos' => 'Marque um e-mail como principal.'],
        corpo($semPrincipal)['error']['fields'] ?? [],
        'com a mensagem em contatos',
    );

    $invalido = api('POST', '/pessoas', pessoa(['contatos' => [
        ['tipo' => 'telefone', 'valor' => '11988887777', 'principal' => true],
        ['tipo' => 'telefone', 'valor' => '123', 'principal' => false],
    ]]));
    afirmarIgual(
        ['contatos.1.valor'],
        array_keys(corpo($invalido)['error']['fields'] ?? []),
        'contato inválido aponta a posição dele na lista',
    );

    $trocado = api('PUT', '/pessoas/' . $id, pessoa([
        'cpf' => $criada['cpf'] ?? '',
        'contatos' => [['tipo' => 'email', 'valor' => 'novo@exemplo.com', 'principal' => true]],
    ]));
    afirmarIgual(
        [['tipo' => 'email', 'valor' => 'novo@exemplo.com', 'principal' => true]],
        corpo($trocado)['data']['contatos'] ?? null,
        'atualizar substitui a lista de contatos',
    );

    apagar($id);
    apagar($semContato);

    return 8;
}

function testeFiltroPorCategoria(): int
{
    $fornecedor = cadastrar(pessoa(['categorias' => ['funcionario', 'fornecedor']]));
    $cliente = cadastrar(pessoa(['categorias' => ['cliente']]));

    $resposta = api('GET', '/pessoas?categoria=fornecedor');
    $dados = corpo($resposta);
    $ids = array_column($dados['data'] ?? [], 'id');

    afirmarIgual(200, $resposta['status'], 'o filtro responde 200');
    afirmar('traz quem é da categoria', in_array($fornecedor, $ids, true));
    afirmar('e deixa de fora quem não é', !in_array($cliente, $ids, true));
    afirmar(
        'todo mundo na resposta é fornecedor',
        array_filter(
            $dados['data'] ?? [],
            static fn (array $item): bool => !in_array('fornecedor', $item['categorias'] ?? [], true),
        ) === [],
    );
    afirmarIgual(count($dados['data'] ?? []), $dados['meta']['total'] ?? -1, 'meta.total conta a lista filtrada');

    $doFornecedor = array_values(array_filter(
        $dados['data'] ?? [],
        static fn (array $item): bool => ($item['id'] ?? 0) === $fornecedor,
    ))[0] ?? [];
    afirmarIgual(
        ['fornecedor', 'funcionario'],
        $doFornecedor['categorias'] ?? null,
        'as categorias saem na ordem cliente, fornecedor, funcionário',
    );

    $invalido = api('GET', '/pessoas?categoria=socio');
    afirmarIgual(422, $invalido['status'], 'categoria desconhecida no filtro responde 422');
    afirmar('com o erro no campo categoria', isset(corpo($invalido)['error']['fields']['categoria']));

    $vazio = api('GET', '/pessoas?categoria=');
    afirmarIgual(200, $vazio['status'], 'filtro vazio é o mesmo que sem filtro');

    apagar($fornecedor);
    apagar($cliente);

    return 9;
}

/**
 * O banco pode ter dados, então o painel é comparado antes e depois de
 * cadastrar uma pessoa, em vez de esperar números absolutos.
 */
function testePainelPelaApi(): int
{
    $hoje = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
    $cidade = 'Cidade Do Teste ' . random_int(1000, 9999);
    $painel = static fn (): array => corpo(api('GET', '/painel'))['data'] ?? [];
    $porCategoria = static fn (array $dados): array => array_column($dados['por_categoria'] ?? [], 'total', 'categoria');
    $porEstado = static fn (array $dados): int => array_column($dados['por_estado'] ?? [], 'total', 'uf')['AC'] ?? 0;

    $resposta = api('GET', '/painel');
    $antes = $painel();

    afirmarIgual(200, $resposta['status'], 'o painel responde 200');
    afirmarIgual(
        ['total', 'por_categoria', 'por_estado', 'por_cidade', 'mes', 'aniversariantes'],
        array_keys($antes),
        'com as seis partes',
    );
    afirmarIgual(
        ['cliente', 'fornecedor', 'funcionario'],
        array_column($antes['por_categoria'], 'categoria'),
        'as três categorias sempre aparecem',
    );
    afirmarIgual((int) $hoje->format('n'), $antes['mes'], 'o mês é o corrente em São Paulo');

    $id = cadastrar(pessoa([
        'nome' => 'Teste Do Painel',
        'data_nascimento' => '1990-' . $hoje->format('m') . '-15',
        'categorias' => ['cliente', 'fornecedor'],
        'endereco' => [
            'cep' => '69900-000', 'logradouro' => 'Rua Um', 'numero' => '1', 'complemento' => '',
            'bairro' => 'Centro', 'cidade' => $cidade, 'uf' => 'AC',
        ],
    ]));
    $depois = $painel();

    afirmarIgual($antes['total'] + 1, $depois['total'], 'cadastrar soma um no total');
    afirmarIgual(
        [$porCategoria($antes)['cliente'] + 1, $porCategoria($antes)['fornecedor'] + 1, $porCategoria($antes)['funcionario']],
        array_values($porCategoria($depois)),
        'e um em cada categoria da pessoa, sem mexer na outra',
    );
    afirmarIgual($porEstado($antes) + 1, $porEstado($depois), 'e um no estado dela');

    $aniversariante = array_values(array_filter(
        $depois['aniversariantes'],
        static fn (array $item): bool => ($item['id'] ?? 0) === $id,
    ))[0] ?? [];
    afirmarIgual(
        ['id' => $id, 'nome' => 'Teste Do Painel', 'dia' => 15, 'idade_que_completa' => (int) $hoje->format('Y') - 1990],
        $aniversariante,
        'e ela entra nos aniversariantes do mês',
    );

    apagar($id);
    afirmarIgual($antes['total'], $painel()['total'], 'excluir devolve o total ao que era');

    $post = api('POST', '/painel', []);
    afirmarIgual(405, $post['status'], 'o painel só aceita GET');

    return 10;
}
