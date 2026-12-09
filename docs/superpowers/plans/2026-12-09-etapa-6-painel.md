# Etapa 6 — Painel: plano de implementação

**Goal:** A tela inicial mostra total de pessoas, pessoas por categoria, por estado, por cidade e os aniversariantes do mês.

**Architecture:** Uma rota nova, `GET /painel`, com `PainelController → PainelService → PessoaRepository`. As contagens são consultas do repositório (SQL no PDO, PHP no dublê), cobertas pelo mesmo contrato. O mês corrente vem do `Relogio`. No site, o painel desenha cartões, barras feitas com `div` e a lista de aniversariantes.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seções 6.4 e 7.2)

## Global Constraints

As mesmas das etapas anteriores.

## Review Focus

1. **Banco vazio:** `/painel` responde zeros e listas vazias; a tela mostra frases de "nada ainda", não barras quebradas nem divisão por zero. Testes em `grupos/painel.php` e `grupos/painel.js`.
2. **Pessoa com duas categorias:** conta nas duas; o total de pessoas não é a soma das categorias. Teste no contrato.
3. **Cadastros antigos** (sem data, endereço ou categoria): entram no total, ficam fora de estado, cidade e aniversariantes, sem erro. Teste no contrato.
4. **Empates:** estados e cidades com o mesmo total saem em ordem alfabética, sempre igual. Teste no contrato.
5. **Cidades com o mesmo nome em estados diferentes:** contam separadas. Teste no contrato.
6. **Aniversariante de 29/02** aparece em fevereiro; quem nasceu este ano "faz 0" e quem faz aniversário hoje continua na lista. Teste em `grupos/painel.php`.
7. **Barra de valor pequeno** ao lado de um valor grande continua visível. Teste em `grupos/painel.js`.

---

### Task 1: Backend

**Files**
- Create: `src/Service/PainelService.php`, `src/Controller/PainelController.php`, `tests/grupos/painel.php`
- Modify: `Repository/PessoaRepository.php`, `Repository/PdoPessoaRepository.php`, `Routes.php`, `Bootstrap.php`
- Modify (testes): `repositorioEmMemoria.php`, `contrato.php`, `unidade.php`, `grupos/rotas.php`, `casos/crud.php`, `rodar.php`

**Interfaces**
- `PessoaRepository`:
  - `total(): int`
  - `totalPorCategoria(): array<string, int>` — sempre as três chaves, na ordem canônica.
  - `totalPorEstado(): list<array{uf: string, total: int}>` — maior primeiro, desempate por UF.
  - `totalPorCidade(int $limite): list<array{cidade: string, uf: string, total: int}>` — maior primeiro, desempate por cidade e UF.
  - `aniversariantesDoMes(int $mes): Pessoa[]` — por dia, depois por nome.
- `PainelService::__construct(PessoaRepository, Relogio)`; `resumo(): array` com `total`, `por_categoria` (`[{categoria, total}]`), `por_estado`, `por_cidade` (10 maiores), `mes` e `aniversariantes` (`[{id, nome, dia, idade_que_completa}]`).
- `PainelController::show(): Response` → `{ "data": resumo }`.
- `Routes::register(Router $router, callable $pessoas, callable $painel)`.
- `Bootstrap` compartilha um repositório (uma conexão) entre os dois serviços, criado só quando uma rota precisa.

### Task 2: Site

**Files**
- Create: `js/painel.js`, `tests/grupos/painel.js`
- Modify: `js/api.js`, `js/ui/painel.js`, `js/app.js`, `index.html`, `css/style.css`, `tests/grupos/api.js`, `tests/rodar.js`

**Interfaces**
- `pessoasApi.painel()` → `data` de `GET /painel`.
- `painel.js`: `larguraDaBarra(total, maximo): number` (percentual de 0 a 100; valor maior que zero nunca fica abaixo de 4), `nomeDoMes(mes): string`.
- `ui/painel.js`: `renderizarPainel(dados | null, { aoEscolherCategoria })`.

**Tela**
- Quatro cartões: total e um por categoria. Clicar num cartão de categoria abre a lista já filtrada.
- "Por estado" e "Por cidade": uma linha por item, com nome, barra proporcional ao maior e o número.
- "Aniversariantes de <mês>": dia, nome (link para o cadastro) e "faz N anos".
- Sem dados: "Nenhum endereço cadastrado ainda." e "Ninguém faz aniversário em <mês>."
- API fora do ar: cartões com "–" e a mensagem de erro.

**Steps (as duas tarefas):** testes primeiro, vistos falhando → implementar → suítes verdes → conferir no navegador → commit por tarefa.
