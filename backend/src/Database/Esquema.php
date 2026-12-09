<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

/**
 * Deixa o banco no formato atual, seja ele novo ou criado por uma versão
 * anterior do projeto. Idempotente: pode rodar a cada subida do container.
 *
 * O schema.sql só cria o que não existe (CREATE TABLE IF NOT EXISTS), então
 * uma tabela antiga não ganha colunas novas por ele. O SQLite também não tem
 * "ADD COLUMN IF NOT EXISTS": por isso a lista abaixo é conferida com
 * PRAGMA table_info antes de cada ALTER TABLE.
 */
final class Esquema
{
    /** Colunas acrescentadas a `pessoas` depois da primeira versão. */
    private const COLUNAS_NOVAS_DE_PESSOAS = [
        'data_nascimento' => 'TEXT',
        'cep' => 'TEXT',
        'logradouro' => 'TEXT',
        'numero' => 'TEXT',
        'complemento' => 'TEXT',
        'bairro' => 'TEXT',
        'cidade' => 'TEXT',
        'uf' => 'TEXT',
    ];

    public static function aplicar(PDO $pdo): void
    {
        $caminho = dirname(__DIR__, 2) . '/database/schema.sql';
        $esquema = file_get_contents($caminho);

        if ($esquema === false) {
            throw new RuntimeException('Arquivo database/schema.sql não encontrado.');
        }

        $pdo->exec($esquema);

        $existentes = array_column($pdo->query('PRAGMA table_info(pessoas)')->fetchAll(PDO::FETCH_ASSOC), 'name');

        foreach (self::COLUNAS_NOVAS_DE_PESSOAS as $coluna => $tipo) {
            if (!in_array($coluna, $existentes, true)) {
                $pdo->exec(sprintf('ALTER TABLE pessoas ADD COLUMN %s %s', $coluna, $tipo));
            }
        }
    }
}
