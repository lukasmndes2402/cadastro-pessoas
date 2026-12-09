<?php

declare(strict_types=1);

/**
 * Carga de demonstração: `php bin/carga-demo.php`, depois do init-db.
 * Não faz nada se o banco já tem alguém ou se DEMO=0.
 */

use App\Config\Config;
use App\Database\Connection;
use App\Demo\CargaDeDemonstracao;
use App\Domain\PessoaValidator;
use App\Exception\ValidationException;
use App\Repository\PdoPessoaRepository;
use App\Service\PessoaService;

require dirname(__DIR__) . '/src/autoload.php';

if (getenv('DEMO') === '0') {
    fwrite(STDOUT, '[carga-demo] DEMO=0: banco sem dados de demonstração.' . PHP_EOL);
    exit(0);
}

try {
    $repositorio = new PdoPessoaRepository(Connection::create(Config::dbPath()));
    $inseridas = (new CargaDeDemonstracao(new PessoaService($repositorio, new PessoaValidator()), $repositorio))->executar();
} catch (ValidationException $erro) {
    fwrite(STDERR, '[carga-demo] Dado de demonstração inválido: ' . json_encode($erro->fields(), JSON_UNESCAPED_UNICODE) . PHP_EOL);
    exit(1);
} catch (Throwable $erro) {
    fwrite(STDERR, sprintf('[carga-demo] Falha: %s%s', $erro->getMessage(), PHP_EOL));
    exit(1);
}

fwrite(STDOUT, $inseridas > 0
    ? sprintf('[carga-demo] %d pessoas fictícias inseridas.%s', $inseridas, PHP_EOL)
    : '[carga-demo] O banco já tem dados: nada inserido.' . PHP_EOL);
