<?php

declare(strict_types=1);

namespace App\Demo;

use App\Repository\PessoaRepository;
use App\Service\PessoaService;

/**
 * Insere as pessoas de demonstração, mas só em banco vazio: quem já
 * cadastrou alguém não ganha dados que não pediu, e subir o container de
 * novo não duplica nada.
 *
 * Passa pelo PessoaService, ou seja, pelas mesmas validações do formulário.
 */
final class CargaDeDemonstracao
{
    public function __construct(
        private readonly PessoaService $service,
        private readonly PessoaRepository $repository,
    ) {
    }

    /** @return int quantas pessoas foram inseridas */
    public function executar(): int
    {
        if ($this->repository->total() > 0) {
            return 0;
        }

        $inseridas = 0;

        foreach (PessoasDeDemonstracao::todas() as $dados) {
            $this->service->criar($dados);
            $inseridas++;
        }

        return $inseridas;
    }
}
