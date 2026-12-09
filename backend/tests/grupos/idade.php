<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Domain\RelogioDoSistema;

function pessoaNascidaEm(?string $data): Pessoa
{
    return new Pessoa(1, 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima', $data);
}

/**
 * Idade: calculada a partir do nascimento e de "hoje", nunca gravada.
 */
function testeIdade(): int
{
    $casos = 0;
    $em = static fn (string $data): DateTimeImmutable => (new RelogioFixo($data))->hoje();

    $comuns = [
        ['1990-05-12', '2026-12-09', 36, 'depois do aniversário do ano'],
        ['1990-05-12', '2026-05-11', 35, 'na véspera do aniversário ainda não virou'],
        ['1990-05-12', '2026-05-12', 36, 'no dia do aniversário já virou'],
        ['2026-12-09', '2026-12-09', 0, 'quem nasceu hoje tem zero anos'],
        ['2000-02-29', '2023-02-28', 22, 'nascido em 29/02: em ano comum, dia 28 ainda não virou'],
        ['2000-02-29', '2023-03-01', 23, 'nascido em 29/02: em ano comum, vira em 1º de março'],
        ['2000-02-29', '2024-02-29', 24, 'nascido em 29/02: em ano bissexto, vira no dia'],
        ['1999-12-31', '2026-01-01', 26, 'virada de ano'],
    ];

    foreach ($comuns as [$nascimento, $hoje, $esperada, $descricao]) {
        afirmarIgual($esperada, pessoaNascidaEm($nascimento)->idadeEm($em($hoje)), $descricao);
        $casos++;
    }

    afirmarIgual(null, pessoaNascidaEm(null)->idadeEm($em('2026-12-09')), 'sem data de nascimento não há idade');
    $casos++;
    afirmarIgual('1990-05-12', pessoaNascidaEm('1990-05-12')->dataNascimento(), 'a entidade guarda a data em AAAA-MM-DD');
    $casos++;
    afirmarIgual(
        '1990-05-12',
        pessoaNascidaEm('1990-05-12')->comId(7)->dataNascimento(),
        'comId preserva a data de nascimento',
    );
    $casos++;

    // 01h30 de 10/12 em UTC ainda é 22h30 de 09/12 em São Paulo.
    $relogio = new RelogioDoSistema(new DateTimeImmutable('2026-12-10 01:30:00', new DateTimeZone('UTC')));
    afirmarIgual(
        '2026-12-09 00:00:00',
        $relogio->hoje()->format('Y-m-d H:i:s'),
        'hoje é o dia em São Paulo, à meia-noite, não o dia em UTC',
    );
    $casos++;

    return $casos;
}
