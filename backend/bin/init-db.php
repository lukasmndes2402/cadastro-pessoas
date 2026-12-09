<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;
use App\Database\Esquema;

require dirname(__DIR__) . '/src/autoload.php';

$dbPath = Config::dbPath();
$dbDir = dirname($dbPath);

if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
    fwrite(STDERR, sprintf("[init-db] Não foi possível criar o diretório: %s%s", $dbDir, PHP_EOL));
    exit(1);
}

try {
    Esquema::aplicar(Connection::create($dbPath));
} catch (Throwable $erro) {
    fwrite(STDERR, sprintf("[init-db] Falha ao preparar o banco: %s%s", $erro->getMessage(), PHP_EOL));
    exit(1);
}

fwrite(STDOUT, sprintf("[init-db] Banco pronto em %s%s", $dbPath, PHP_EOL));
