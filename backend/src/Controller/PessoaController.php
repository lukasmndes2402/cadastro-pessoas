<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Pessoa;
use App\Domain\Relogio;
use App\Http\PessoaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\PessoaService;

/**
 * Camada HTTP: traduz requisição em chamadas de serviço
 * e serviço em resposta JSON.
 */
final class PessoaController
{
    public function __construct(
        private readonly PessoaService $service,
        private readonly Relogio $relogio,
    ) {
    }

    public function index(Request $request): Response
    {
        $pessoas = array_map(
            $this->apresentar(...),
            $this->service->listar($request->query('categoria')),
        );

        return Response::json([
            'data' => $pessoas,
            'meta' => ['total' => count($pessoas)],
        ]);
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => $this->apresentar($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $pessoa = $this->service->criar($request->json());

        return Response::json(
            ['data' => $this->apresentar($pessoa)],
            201,
            ['Location' => '/pessoas/' . $pessoa->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => $this->apresentar($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function apresentar(Pessoa $pessoa): array
    {
        return PessoaPresenter::toArray($pessoa, $this->relogio->hoje());
    }
}
