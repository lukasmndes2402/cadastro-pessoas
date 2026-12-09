<?php

declare(strict_types=1);

use App\Domain\PessoaValidator;

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function enderecoValido(array $troca = []): array
{
    return $troca + [
        'cep' => '01001-000',
        'logradouro' => 'Praça da Sé',
        'numero' => '100',
        'complemento' => 'lado ímpar',
        'bairro' => 'Sé',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
    ];
}

/**
 * Endereço: opcional, mas completo quando informado.
 */
function testeEndereco(): int
{
    $casos = 0;
    $validador = new PessoaValidator(new RelogioFixo('2026-12-09'));
    $validar = static fn (mixed $endereco) => $validador->validar(dadosValidos(['endereco' => $endereco]));

    $semEndereco = [
        'ausente' => dadosValidos(),
        'null' => dadosValidos(['endereco' => null]),
        'objeto vazio' => dadosValidos(['endereco' => []]),
        'todos os campos vazios' => dadosValidos(['endereco' => array_fill_keys(array_keys(enderecoValido()), ' ')]),
    ];

    foreach ($semEndereco as $descricao => $dados) {
        $resultado = $validador->validar($dados);
        afirmarIgual([[], null], [$resultado->erros(), $resultado->dados()['endereco']], "sem endereço ($descricao) é válido e vira null");
        $casos++;
    }

    $completo = $validar(enderecoValido(['uf' => 'sp', 'logradouro' => '  Praça   da Sé ']));
    afirmarIgual([], $completo->erros(), 'aceita o endereço completo');
    $casos++;
    afirmarIgual(
        [
            'cep' => '01001000',
            'logradouro' => 'Praça da Sé',
            'numero' => '100',
            'complemento' => 'lado ímpar',
            'bairro' => 'Sé',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
        ],
        $completo->dados()['endereco'],
        'guarda o CEP só com dígitos, a UF em maiúsculas e os espaços aparados',
    );
    $casos++;
    afirmarIgual([], $validar(enderecoValido(['complemento' => '']))->erros(), 'o complemento é opcional');
    $casos++;
    afirmarIgual([], $validar(enderecoValido(['numero' => 's/n']))->erros(), 'número aceita texto como s/n');
    $casos++;

    $recusas = [
        'cep vazio' => [['cep' => ''], 'endereco.cep', 'O CEP é obrigatório.'],
        'cep curto' => [['cep' => '0100'], 'endereco.cep', 'O CEP deve conter 8 dígitos.'],
        'cep comprido' => [['cep' => '010010001'], 'endereco.cep', 'O CEP deve conter 8 dígitos.'],
        'logradouro vazio' => [['logradouro' => ''], 'endereco.logradouro', 'O logradouro é obrigatório.'],
        'logradouro longo' => [['logradouro' => str_repeat('a', 121)], 'endereco.logradouro', 'O logradouro deve ter no máximo 120 caracteres.'],
        'número vazio' => [['numero' => ''], 'endereco.numero', 'O número é obrigatório.'],
        'número longo' => [['numero' => str_repeat('1', 11)], 'endereco.numero', 'O número deve ter no máximo 10 caracteres.'],
        'complemento longo' => [['complemento' => str_repeat('a', 61)], 'endereco.complemento', 'O complemento deve ter no máximo 60 caracteres.'],
        'bairro vazio' => [['bairro' => ''], 'endereco.bairro', 'O bairro é obrigatório.'],
        'bairro longo' => [['bairro' => str_repeat('a', 81)], 'endereco.bairro', 'O bairro deve ter no máximo 80 caracteres.'],
        'cidade vazia' => [['cidade' => ''], 'endereco.cidade', 'A cidade é obrigatória.'],
        'cidade longa' => [['cidade' => str_repeat('a', 81)], 'endereco.cidade', 'A cidade deve ter no máximo 80 caracteres.'],
        'uf vazia' => [['uf' => ''], 'endereco.uf', 'O estado é obrigatório.'],
        'uf que não existe' => [['uf' => 'XX'], 'endereco.uf', 'Estado inválido. Use a sigla com duas letras, como SP.'],
        'uf por extenso' => [['uf' => 'São Paulo'], 'endereco.uf', 'Estado inválido. Use a sigla com duas letras, como SP.'],
    ];

    foreach ($recusas as $descricao => [$troca, $chave, $mensagem]) {
        afirmarIgual([$chave => $mensagem], $validar(enderecoValido($troca))->erros(), "recusa $descricao");
        $casos++;
    }

    afirmarIgual(
        ['endereco.logradouro', 'endereco.numero', 'endereco.bairro', 'endereco.cidade', 'endereco.uf'],
        array_keys($validar(['cep' => '01001-000'])->erros()),
        'endereço só com CEP aponta cada campo que falta',
    );
    $casos++;
    afirmarIgual(
        ['endereco.cep', 'endereco.logradouro', 'endereco.numero', 'endereco.bairro', 'endereco.uf'],
        array_keys($validar(['cidade' => 'Recife'])->erros()),
        'endereço só com cidade também',
    );
    $casos++;

    foreach (['texto' => 'Praça da Sé, 100', 'número' => 7, 'lista' => ['01001-000', 'Praça da Sé']] as $descricao => $valor) {
        afirmarIgual(['endereco' => 'Endereço inválido.'], $validar($valor)->erros(), "endereco como $descricao é recusado");
        $casos++;
    }

    afirmarIgual(
        ['endereco.uf' => 'O estado é obrigatório.'],
        $validar(enderecoValido(['uf' => ['SP']]))->erros(),
        'campo do endereço que não é texto conta como vazio',
    );
    $casos++;

    return $casos;
}
