<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\PainelController;
use App\Controller\PessoaController;
use App\Database\Connection;
use App\Domain\PessoaValidator;
use App\Domain\Relogio;
use App\Domain\RelogioDoSistema;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoPessoaRepository;
use App\Repository\PessoaRepository;
use App\Service\PainelService;
use App\Service\PessoaService;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    public function __construct(
        private readonly ErrorHandler $errorHandler = new ErrorHandler(),
        private readonly Relogio $relogio = new RelogioDoSistema(),
    ) {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            $response = $request->method() === 'OPTIONS'
                ? Response::noContent() // resposta ao preflight do navegador
                : $this->router()->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        // As fábricas adiam a criação do controller (e da conexão PDO) até que
        // uma rota que precisa do banco seja realmente despachada.
        Routes::register(
            $router,
            fn (): PessoaController => new PessoaController($this->pessoaService(), $this->relogio),
            fn (): PainelController => new PainelController($this->painelService()),
        );

        return $router;
    }

    private function pessoaService(): PessoaService
    {
        return new PessoaService($this->repositorio(), new PessoaValidator($this->relogio));
    }

    private function painelService(): PainelService
    {
        return new PainelService($this->repositorio(), $this->relogio);
    }

    /**
     * Único lugar que escolhe a implementação de PessoaRepository.
     * Trocar de banco = trocar esta linha.
     */
    private function repositorio(): PessoaRepository
    {
        return new PdoPessoaRepository(Connection::create(Config::dbPath()));
    }
}
