<?php

declare(strict_types=1);

namespace App;

use App\Controller\PainelController;
use App\Controller\PessoaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * Cada controller entra como fábrica (callable): só é construído quando uma
 * rota dele casa. /health e caminhos inexistentes não abrem conexão com o
 * banco.
 */
final class Routes
{
    /**
     * @param callable(): PessoaController $controller
     * @param callable(): PainelController $painel
     */
    public static function register(Router $router, callable $controller, callable $painel): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        $router->get('/painel', static fn (): Response => $painel()->show());

        $router->get('/pessoas', static fn (Request $request): Response => $controller()->index($request));
        $router->post('/pessoas', static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
    }
}
