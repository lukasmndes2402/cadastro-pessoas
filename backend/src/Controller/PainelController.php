<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Service\PainelService;

/**
 * Camada HTTP do painel: o resumo do serviço já está no formato do contrato.
 */
final class PainelController
{
    public function __construct(private readonly PainelService $service)
    {
    }

    public function show(): Response
    {
        return Response::json(['data' => $this->service->resumo()]);
    }
}
