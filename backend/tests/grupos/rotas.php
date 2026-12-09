<?php

declare(strict_types=1);

use App\Exception\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Routes;

/**
 * O roteador e a tabela de rotas, sem servidor HTTP.
 *
 * Dois pontos fixados aqui: (1) {id:int} recusa valor não numérico antes de
 * qualquer consulta; (2) o controller é uma fábrica, então /health e 404 não
 * constroem o controller nem abrem conexão com o banco.
 */

function pedidoDeTeste(string $metodo, string $caminho): Request
{
    $_SERVER['REQUEST_METHOD'] = $metodo;
    $_SERVER['REQUEST_URI'] = $caminho;
    $_SERVER['CONTENT_TYPE'] = 'application/json';

    return Request::fromGlobals();
}

function testeRotas(): int
{
    $casos = 0;

    $comConsulta = pedidoDeTeste('GET', '/pessoas?categoria=cliente&vazio=');
    afirmarIgual('/pessoas', $comConsulta->path(), 'o caminho não inclui a consulta');
    $casos++;
    afirmarIgual('cliente', $comConsulta->query('categoria'), 'query lê um parâmetro da consulta');
    $casos++;
    afirmarIgual('', $comConsulta->query('vazio'), 'parâmetro vazio vem como texto vazio');
    $casos++;
    afirmarIgual(null, $comConsulta->query('ausente'), 'parâmetro ausente vem como null');
    $casos++;
    afirmarIgual(
        null,
        pedidoDeTeste('GET', '/pessoas?categoria[]=cliente')->query('categoria'),
        'parâmetro em forma de lista é ignorado',
    );
    $casos++;
    $construcoes = 0;

    $router = new Router();

    $paineis = 0;

    Routes::register(
        $router,
        static function () use (&$construcoes): never {
            $construcoes++;

            throw new RuntimeException('a fábrica não deveria ser chamada');
        },
        static function () use (&$paineis): never {
            $paineis++;

            throw new RuntimeException('fábrica do painel');
        },
    );

    $painel = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/painel')));
    afirmarIgual(
        ['fábrica do painel', 1, 0],
        [$painel->getMessage(), $paineis, $construcoes],
        '/painel constrói só o controller do painel',
    );
    $casos++;
    $painelPost = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('POST', '/painel')));
    afirmar(
        'POST /painel responde 405, sem construir nada',
        $painelPost instanceof HttpException && $painelPost->status() === 405 && $paineis === 1,
        'recebi ' . $painelPost::class,
    );
    $casos++;

    $health = $router->dispatch(pedidoDeTeste('GET', '/health'));
    afirmarIgual(200, $health->status, '/health responde 200');
    $casos++;
    afirmarIgual(0, $construcoes, '/health não constrói o controller nem abre PDO');
    $casos++;

    $ausente = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas/abc')));
    afirmar(
        'id não numérico não casa com {id:int}',
        $ausente instanceof HttpException
            && $ausente->status() === 404
            && $ausente->errorCode() === 'route_not_found',
        'recebi ' . $ausente::class,
    );
    $casos++;
    afirmarIgual(0, $construcoes, 'e o controller segue sem ser construído');
    $casos++;

    $disparou = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas')));
    afirmar(
        'a fábrica é chamada quando a rota casa',
        $disparou instanceof RuntimeException,
        'recebi ' . $disparou::class,
    );
    $casos++;
    afirmarIgual(1, $construcoes, 'uma única vez por requisição');
    $casos++;

    $tipoInvalido = capturar(static function (): void {
        (new Router())->get('/x/{id:uuid}', static fn (): Response => Response::json([]));
    });
    afirmar(
        'tipo de parâmetro desconhecido falha no registro da rota',
        $tipoInvalido instanceof InvalidArgumentException,
        'recebi ' . $tipoInvalido::class,
    );
    $casos++;

    unset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['CONTENT_TYPE']);

    return $casos;
}
