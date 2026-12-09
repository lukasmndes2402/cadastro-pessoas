<?php

declare(strict_types=1);

use App\Domain\PessoaValidator;
use App\Domain\ValidationResult;

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function dadosValidos(array $troca = []): array
{
    return $troca + [
        'nome' => 'Maria da Silva',
        'cpf' => '111.444.777-35',
        'rg' => 'MG-1234',
        'nome_genitora' => 'Ana Lima',
        'data_nascimento' => '1990-05-12',
        'categorias' => ['cliente'],
    ];
}

function testeValidacao(): int
{
    $casos = 0;
    $validador = new PessoaValidator(new RelogioFixo('2026-12-09'));

    $resultado = $validador->validar(dadosValidos());
    afirmarIgual(true, $resultado->valido(), 'aceita os campos válidos');
    $casos++;
    afirmarIgual([], $resultado->erros(), 'sem erro quando aceita');
    $casos++;
    afirmarIgual('11144477735', $resultado->dados()['cpf'], 'normaliza o CPF para dígitos');
    $casos++;

    $espacos = $validador->validar(dadosValidos([
        'nome' => '  Maria   da   Silva  ',
        'nome_genitora' => " Ana\tLima ",
    ]));
    afirmarIgual(
        ['Maria da Silva', 'Ana Lima'],
        [$espacos->dados()['nome'], $espacos->dados()['nome_genitora']],
        'colapsa espaços repetidos nos nomes',
    );
    $casos++;

    $recusas = [
        'nome vazio' => [['nome' => ''], 'O nome é obrigatório.'],
        'nome curto' => [['nome' => 'Jo'], 'O nome deve ter no mínimo 3 caracteres.'],
        'nome com número' => [['nome' => 'Maria 2'], 'O nome contém caracteres inválidos.'],
        'nome longo demais' => [['nome' => str_repeat('a', 121)], 'O nome deve ter no máximo 120 caracteres.'],
        'cpf vazio' => [['cpf' => ''], 'O CPF é obrigatório.'],
        'cpf curto' => [['cpf' => '123'], 'O CPF deve conter 11 dígitos.'],
        'cpf com verificador errado' => [['cpf' => '111.444.777-36'], 'O CPF informado é inválido.'],
        'rg vazio' => [['rg' => ''], 'O RG é obrigatório.'],
        'rg curto' => [['rg' => '123'], 'O RG deve ter entre 4 e 20 caracteres.'],
        'rg com símbolo' => [['rg' => 'MG@1234'], 'O RG contém caracteres inválidos.'],
        'genitora vazia' => [['nome_genitora' => ''], 'O nome da genitora é obrigatório.'],
        'genitora curta' => [['nome_genitora' => 'Al'], 'O nome da genitora deve ter no mínimo 3 caracteres.'],
        'nascimento vazio' => [['data_nascimento' => ''], 'A data de nascimento é obrigatória.'],
        'nascimento no formato brasileiro' => [['data_nascimento' => '12/05/1990'], 'A data de nascimento deve estar no formato AAAA-MM-DD.'],
        'nascimento com hora' => [['data_nascimento' => '1990-05-12T10:00'], 'A data de nascimento deve estar no formato AAAA-MM-DD.'],
        'nascimento em 30 de fevereiro' => [['data_nascimento' => '2023-02-30'], 'A data de nascimento não existe no calendário.'],
        'nascimento no mês 13' => [['data_nascimento' => '2023-13-01'], 'A data de nascimento não existe no calendário.'],
        'nascimento amanhã' => [['data_nascimento' => '2026-12-10'], 'A data de nascimento não pode estar no futuro.'],
        'nascimento há mais de 130 anos' => [['data_nascimento' => '1896-12-08'], 'A data de nascimento não pode ser de mais de 130 anos atrás.'],
    ];

    foreach ($recusas as $descricao => [$troca, $mensagem]) {
        $erros = $validador->validar(dadosValidos($troca))->erros();
        afirmarIgual([$mensagem], array_values($erros), "recusa $descricao com a mensagem certa");
        $casos++;
    }

    $naoTexto = $validador->validar(dadosValidos(['nome' => ['Maria']]));
    afirmarIgual('O nome é obrigatório.', $naoTexto->erros()['nome'] ?? '', 'campo que não é texto conta como vazio');
    $casos++;

    $aceitas = [
        'hoje' => '2026-12-09',
        'há exatamente 130 anos' => '1896-12-09',
        '29 de fevereiro de ano bissexto' => '2000-02-29',
    ];

    foreach ($aceitas as $descricao => $data) {
        $resultado = $validador->validar(dadosValidos(['data_nascimento' => $data]));
        afirmarIgual([], $resultado->erros(), "aceita nascimento $descricao");
        $casos++;
    }

    afirmarIgual(
        '1990-05-12',
        $validador->validar(dadosValidos(['data_nascimento' => ' 1990-05-12 ']))->dados()['data_nascimento'],
        'apara espaços em volta da data',
    );
    $casos++;

    $semCategoria = 'Escolha pelo menos uma categoria.';
    $categoriaInvalida = 'Categoria inválida. Use cliente, fornecedor ou funcionario.';
    $categoriasRecusadas = [
        'lista vazia' => [[], $semCategoria],
        'null' => [null, $semCategoria],
        'texto no lugar da lista' => ['cliente', $semCategoria],
        'número no lugar da lista' => [7, $semCategoria],
        'valor desconhecido' => [['cliente', 'socio'], $categoriaInvalida],
        'item que não é texto' => [[['cliente']], $categoriaInvalida],
        'item com maiúsculas' => [['Cliente'], $categoriaInvalida],
        'objeto no lugar da lista' => [['a' => 'cliente'], $semCategoria],
    ];

    foreach ($categoriasRecusadas as $descricao => [$valor, $mensagem]) {
        $erros = $validador->validar(dadosValidos(['categorias' => $valor]))->erros();
        afirmarIgual(['categorias' => $mensagem], $erros, "recusa categorias: $descricao");
        $casos++;
    }

    afirmarIgual(
        ['cliente', 'funcionario'],
        $validador->validar(dadosValidos(['categorias' => ['funcionario', 'cliente', 'cliente']]))->dados()['categorias'],
        'categorias repetidas viram uma só, na ordem cliente, fornecedor, funcionário',
    );
    $casos++;
    afirmarIgual(
        ['cliente', 'fornecedor', 'funcionario'],
        $validador->validar(dadosValidos(['categorias' => ['funcionario', 'fornecedor', 'cliente']]))->dados()['categorias'],
        'aceita as três categorias juntas',
    );
    $casos++;

    $tudoErrado = $validador->validar(['nome' => '', 'cpf' => '', 'rg' => '', 'nome_genitora' => '']);
    afirmarIgual(
        ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'categorias'],
        array_keys($tudoErrado->erros()),
        'devolve um erro por campo, todos de uma vez',
    );
    $casos++;

    return $casos;
}

function testeResultado(): int
{
    $casos = 0;

    $limpo = new ValidationResult(['nome' => 'Maria']);
    afirmarIgual(true, $limpo->valido(), 'resultado sem erro é válido');
    $casos++;

    $comFalha = $limpo->comErro('cpf', 'O CPF é obrigatório.');
    afirmarIgual(true, $limpo->valido(), 'comErro devolve nova instância e não altera a original');
    $casos++;
    afirmarIgual(false, $comFalha->valido(), 'o novo resultado é inválido');
    $casos++;
    afirmarIgual(['nome' => 'Maria'], $comFalha->dados(), 'e preserva os dados normalizados');
    $casos++;

    $segunda = $comFalha->comErro('cpf', 'outra mensagem');
    afirmarIgual(
        'O CPF é obrigatório.',
        $segunda->erros()['cpf'] ?? '',
        'acrescentar erro ao mesmo campo não sobrescreve o primeiro',
    );
    $casos++;

    return $casos;
}
