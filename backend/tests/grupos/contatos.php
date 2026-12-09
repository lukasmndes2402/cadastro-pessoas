<?php

declare(strict_types=1);

use App\Domain\PessoaValidator;

/**
 * Contatos: vários telefones e e-mails, um principal de cada tipo.
 */
function testeContatos(): int
{
    $casos = 0;
    $validador = new PessoaValidator(new RelogioFixo('2026-12-09'));
    $validar = static fn (mixed $contatos) => $validador->validar(dadosValidos(['contatos' => $contatos]));
    $tel = static fn (string $valor, bool $principal = false): array => ['tipo' => 'telefone', 'valor' => $valor, 'principal' => $principal];
    $email = static fn (string $valor, bool $principal = false): array => ['tipo' => 'email', 'valor' => $valor, 'principal' => $principal];

    foreach (['ausente' => dadosValidos(), 'null' => dadosValidos(['contatos' => null]), 'lista vazia' => dadosValidos(['contatos' => []])] as $descricao => $dados) {
        $resultado = $validador->validar($dados);
        afirmarIgual([[], []], [$resultado->erros(), $resultado->dados()['contatos']], "sem contatos ($descricao) é válido");
        $casos++;
    }

    $varios = $validar([
        $tel('(11) 98888-7777', true),
        $tel('11 3888-7777'),
        $email(' Maria@Exemplo.COM ', true),
    ]);
    afirmarIgual([], $varios->erros(), 'aceita vários contatos com um principal de cada tipo');
    $casos++;
    afirmarIgual(
        [
            ['tipo' => 'telefone', 'valor' => '11988887777', 'principal' => true],
            ['tipo' => 'telefone', 'valor' => '1138887777', 'principal' => false],
            ['tipo' => 'email', 'valor' => 'maria@exemplo.com', 'principal' => true],
        ],
        $varios->dados()['contatos'],
        'guarda telefone só com dígitos e e-mail em minúsculas, na ordem informada',
    );
    $casos++;
    afirmarIgual([], $validar([$email('ana@exemplo.com', true)])->erros(), 'só e-mail, sem telefone, é válido');
    $casos++;

    $porItem = [
        'telefone vazio' => [$tel('', true), 'contatos.0.valor', 'O telefone é obrigatório.'],
        'telefone curto' => [$tel('98888-7777', true), 'contatos.0.valor', 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
        'telefone comprido' => [$tel('5511988887777', true), 'contatos.0.valor', 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
        'e-mail vazio' => [$email(' ', true), 'contatos.0.valor', 'O e-mail é obrigatório.'],
        'e-mail sem arroba' => [$email('maria.exemplo.com', true), 'contatos.0.valor', 'O e-mail informado é inválido.'],
        'e-mail sem domínio' => [$email('maria@', true), 'contatos.0.valor', 'O e-mail informado é inválido.'],
        'e-mail longo' => [$email(str_repeat('a', 250) . '@x.com', true), 'contatos.0.valor', 'O e-mail deve ter no máximo 254 caracteres.'],
        'tipo desconhecido' => [['tipo' => 'fax', 'valor' => '1', 'principal' => true], 'contatos.0.tipo', 'Tipo de contato inválido. Use telefone ou email.'],
        'tipo ausente' => [['valor' => '11988887777', 'principal' => true], 'contatos.0.tipo', 'Tipo de contato inválido. Use telefone ou email.'],
        'item que é texto' => ['11988887777', 'contatos.0', 'Contato inválido.'],
        'item que é lista' => [['telefone', '11988887777'], 'contatos.0', 'Contato inválido.'],
    ];

    foreach ($porItem as $descricao => [$item, $chave, $mensagem]) {
        afirmarIgual([$chave => $mensagem], $validar([$item])->erros(), "recusa $descricao");
        $casos++;
    }

    afirmarIgual(
        ['contatos.2.valor' => 'O e-mail informado é inválido.'],
        $validar([$tel('11988887777', true), $email('ana@exemplo.com', true), $email('errado')])->erros(),
        'o erro aponta a posição do contato na lista',
    );
    $casos++;

    foreach (['texto' => 'x', 'número' => 7, 'objeto' => ['tipo' => 'telefone', 'valor' => '11988887777']] as $descricao => $valor) {
        afirmarIgual(['contatos' => 'Contatos inválidos.'], $validar($valor)->erros(), "contatos como $descricao é recusado");
        $casos++;
    }

    afirmarIgual(
        ['contatos.1.valor' => 'Este contato está repetido.'],
        $validar([$tel('(11) 98888-7777', true), $tel('11988887777')])->erros(),
        'o mesmo telefone escrito de dois jeitos é repetido',
    );
    $casos++;
    afirmarIgual(
        ['contatos.1.valor' => 'Este contato está repetido.'],
        $validar([$email('ana@exemplo.com', true), $email('ANA@Exemplo.com')])->erros(),
        'o mesmo e-mail com maiúsculas diferentes é repetido',
    );
    $casos++;

    $principais = [
        'nenhum telefone principal' => [[$tel('11988887777'), $tel('1138887777')], 'Marque um telefone como principal.'],
        'dois telefones principais' => [[$tel('11988887777', true), $tel('1138887777', true)], 'Marque só um telefone como principal.'],
        'nenhum e-mail principal' => [[$tel('11988887777', true), $email('ana@exemplo.com')], 'Marque um e-mail como principal.'],
        'dois e-mails principais' => [[$email('ana@exemplo.com', true), $email('bia@exemplo.com', true)], 'Marque só um e-mail como principal.'],
        'principal como texto "true"' => [[['tipo' => 'telefone', 'valor' => '11988887777', 'principal' => 'true']], 'Marque um telefone como principal.'],
        'principal como texto "false"' => [[['tipo' => 'telefone', 'valor' => '11988887777', 'principal' => 'false']], 'Marque um telefone como principal.'],
        'principal ausente' => [[['tipo' => 'email', 'valor' => 'ana@exemplo.com']], 'Marque um e-mail como principal.'],
    ];

    foreach ($principais as $descricao => [$contatos, $mensagem]) {
        afirmarIgual(['contatos' => $mensagem], $validar($contatos)->erros(), "recusa $descricao");
        $casos++;
    }

    $cinco = array_map(static fn (int $n): array => $tel('1198888000' . $n, $n === 0), range(0, 4));
    afirmarIgual([], $validar($cinco)->erros(), 'aceita cinco telefones');
    $casos++;
    afirmarIgual(
        ['contatos' => 'Informe no máximo 5 telefones e 5 e-mails.'],
        $validar([...$cinco, $tel('11988880005')])->erros(),
        'recusa o sexto telefone',
    );
    $casos++;
    $seisEmails = array_map(static fn (int $n): array => $email("p$n@exemplo.com", $n === 0), range(0, 5));
    afirmarIgual(
        ['contatos' => 'Informe no máximo 5 telefones e 5 e-mails.'],
        $validar($seisEmails)->erros(),
        'recusa o sexto e-mail',
    );
    $casos++;

    return $casos;
}
