<?php

declare(strict_types=1);

use App\Demo\CargaDeDemonstracao;
use App\Demo\PessoasDeDemonstracao;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Domain\PessoaValidator;
use App\Service\PessoaService;

/**
 * A carga de demonstração passa pelo serviço e pelo validador de verdade:
 * um dado fictício inválido quebra este teste, não a subida do container.
 */
function testeDemonstracao(): int
{
    $casos = 0;
    $relogio = new RelogioFixo('2026-12-09');
    $repositorio = new PessoaRepositoryEmMemoria();
    $carga = new CargaDeDemonstracao(new PessoaService($repositorio, new PessoaValidator($relogio)), $repositorio);

    $dados = PessoasDeDemonstracao::todas();
    afirmarIgual(30, count($dados), 'são 30 pessoas de demonstração');
    $casos++;

    afirmarIgual(30, $carga->executar(), 'no banco vazio, todas passam pela validação e entram');
    $casos++;
    afirmarIgual(30, $repositorio->total(), 'e ficam gravadas');
    $casos++;
    afirmarIgual([0, 30], [$carga->executar(), $repositorio->total()], 'rodar de novo não insere nada');
    $casos++;

    $comGente = new PessoaRepositoryEmMemoria();
    $comGente->criar(new Pessoa(null, 'Já Estava Aqui', new Cpf('11144477735'), 'RG-1', 'Mãe'));
    $outra = new CargaDeDemonstracao(new PessoaService($comGente, new PessoaValidator($relogio)), $comGente);
    afirmarIgual([0, 1], [$outra->executar(), $comGente->total()], 'banco que já tem alguém fica como está');
    $casos++;

    $porCategoria = $repositorio->totalPorCategoria();
    afirmar('as três categorias aparecem', min($porCategoria) >= 5, json_encode($porCategoria));
    $casos++;

    $semAniversariante = array_values(array_filter(
        range(1, 12),
        static fn (int $mes): bool => $repositorio->aniversariantesDoMes($mes) === [],
    ));
    afirmarIgual([], $semAniversariante, 'há aniversariante em todos os meses');
    $casos++;

    afirmar('espalhadas por pelo menos 8 estados', count($repositorio->totalPorEstado()) >= 8, (string) count($repositorio->totalPorEstado()));
    $casos++;

    $pessoas = $repositorio->todos();
    $emails = [];
    $comDuasCategorias = 0;
    $semEndereco = 0;
    $semContato = 0;

    foreach ($pessoas as $pessoa) {
        $comDuasCategorias += count($pessoa->categorias()) > 1 ? 1 : 0;
        $semEndereco += $pessoa->endereco() === null ? 1 : 0;
        $semContato += $pessoa->contatos() === [] ? 1 : 0;

        foreach ($pessoa->contatos() as $contato) {
            if ($contato->tipo() === 'email') {
                $emails[] = $contato->valor();
            }
        }
    }

    afirmarIgual(
        [],
        array_values(array_filter($emails, static fn (string $email): bool => !str_ends_with($email, '@exemplo.com'))),
        'todo e-mail é de @exemplo.com',
    );
    $casos++;
    afirmar('há e-mails', count($emails) >= 20, (string) count($emails));
    $casos++;
    afirmar(
        'os casos da tela aparecem: duas categorias, sem endereço e sem contato',
        $comDuasCategorias >= 3 && $semEndereco >= 1 && $semContato >= 1,
        "$comDuasCategorias / $semEndereco / $semContato",
    );
    $casos++;

    return $casos;
}
