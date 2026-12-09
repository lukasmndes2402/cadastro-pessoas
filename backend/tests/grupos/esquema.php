<?php

declare(strict_types=1);

use App\Database\Esquema;

function pdoVazio(): PDO
{
    return new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/** @return string[] */
function colunasDe(PDO $pdo, string $tabela): array
{
    $colunas = array_column($pdo->query("PRAGMA table_info($tabela)")->fetchAll(), 'name');
    sort($colunas); // a ordem muda entre CREATE e ALTER; o que importa é o conjunto

    return $colunas;
}

/**
 * Esquema: banco novo nasce completo; banco antigo (volume criado pelo
 * projeto original) ganha o que falta sem perder ninguém.
 */
function testeEsquema(): int
{
    $casos = 0;

    $novo = pdoVazio();
    Esquema::aplicar($novo);
    afirmar(
        'banco novo nasce com data_nascimento',
        in_array('data_nascimento', colunasDe($novo, 'pessoas'), true),
    );
    $casos++;

    $antigo = pdoVazio();
    $antigo->exec(
        "CREATE TABLE pessoas (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            nome           TEXT NOT NULL,
            cpf            TEXT NOT NULL UNIQUE,
            rg             TEXT NOT NULL,
            nome_genitora  TEXT NOT NULL,
            criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
            atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
        )",
    );
    $antigo->exec("INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES ('Zeca Prado', '52998224725', 'SP-1', 'Rita Prado')");

    Esquema::aplicar($antigo);
    afirmar(
        'banco antigo ganha a coluna data_nascimento',
        in_array('data_nascimento', colunasDe($antigo, 'pessoas'), true),
    );
    $casos++;
    afirmarIgual(
        ['nome' => 'Zeca Prado', 'data_nascimento' => null],
        $antigo->query('SELECT nome, data_nascimento FROM pessoas')->fetch(),
        'sem perder quem já estava cadastrado, que fica sem data',
    );
    $casos++;

    Esquema::aplicar($antigo);
    afirmarIgual(
        1,
        (int) $antigo->query('SELECT COUNT(*) FROM pessoas')->fetchColumn(),
        'aplicar de novo não quebra nem duplica nada',
    );
    $casos++;
    afirmarIgual(
        colunasDe($novo, 'pessoas'),
        colunasDe($antigo, 'pessoas'),
        'e o banco antigo termina com as mesmas colunas do novo',
    );
    $casos++;

    return $casos;
}
