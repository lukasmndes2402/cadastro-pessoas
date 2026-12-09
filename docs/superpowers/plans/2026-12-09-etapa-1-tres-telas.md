# Etapa 1 — Três telas e visual novo: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** O site passa a ter três telas (Painel, Pessoas, formulário) trocadas pelo endereço `#/…`, com barra de menu azul no topo; o CRUD atual continua funcionando dentro delas.

**Architecture:** Um `index.html` só, com três `<section data-tela>` das quais uma fica visível. Uma função pura (`lerRota`) traduz `location.hash` em `{ tela, id }`; `app.js` escuta `hashchange`, mostra a tela e carrega os dados dela. Nenhuma mudança no backend nesta etapa.

**Tech Stack:** HTML, CSS e ES Modules puros; testes no mini-runner do projeto (`frontend/tests`), rodando em Node sem DOM.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seções 7.1, 7.2, 7.4 e etapa 1 da seção 10)

## Global Constraints

- Sem framework e sem dependências; nada de `npm install`.
- DOM só com `createElement` e `textContent`; nunca `innerHTML`.
- Tema claro, azul como cor principal, menu horizontal no topo. Nada de tema escuro, roxo ou menu lateral.
- Teste antes do código, no estilo de `frontend/tests/grupos/*.js` (função que devolve o número de casos).
- As três suítes ficam verdes ao fim da etapa:
  `docker compose --profile testes run --rm unidade`, `... run --rm testes` (com a stack no ar) e `... run --rm frontend-testes`.
- `docker compose up --build` continua subindo tudo.
- A trava de envio duplo e a máscara de CPF com cursor preservado não mudam.

## Review Focus

1. **Endereço desconhecido ou malformado** (`#/xyz`, `#/pessoas/abc`, `#/pessoas/0`, `#/pessoas/12/extra`): cai no painel, sem erro no console. Teste na tarefa 1.
2. **`#/pessoas/999` (id que não existe):** mostra a mensagem de erro da API e volta para a lista, em vez de deixar um formulário de edição vazio. Conferência no navegador, tarefa 2.
3. **Troca rápida de tela:** a resposta atrasada de uma tela não pode pintar dados na tela seguinte (ex.: abrir `#/pessoas/3` e clicar em "Nova pessoa" antes de a busca voltar não pode preencher o formulário novo). Guarda em `app.js`, tarefa 2.
4. **Recarregar a página numa tela interna** (`#/pessoas` ou `#/pessoas/12`): continua na mesma tela. Conferência no navegador, tarefa 2.
5. **API fora do ar ao abrir o painel:** aparece a mensagem de erro e o cartão mostra "–", não um número errado nem tela em branco. Conferência no navegador, tarefa 2.

---

### Task 1: Leitura do endereço das telas

**Files:**
- Create: `frontend/public/js/rotas.js`
- Create: `frontend/tests/grupos/rotas.js`
- Modify: `frontend/tests/rodar.js` (registrar o grupo `rotas`)

**Interfaces:**
- Produces: `lerRota(hash: string): { tela: 'painel' | 'pessoas' | 'formulario', id: number | null }` e as constantes de endereço `ROTA_PAINEL = '#/painel'`, `ROTA_PESSOAS = '#/pessoas'`, `ROTA_NOVA = '#/pessoas/nova'`, mais `rotaDeEdicao(id: number): string` (`'#/pessoas/12'`).

- [ ] **Step 1: Escrever o teste que falha** — `frontend/tests/grupos/rotas.js` exporta `testeRotas()`:

```js
import { lerRota, rotaDeEdicao, ROTA_NOVA } from '../../public/js/rotas.js';
import { afirmarIgual } from '../assertivas.js';

export function testeRotas() {
  const casos = [
    ['', { tela: 'painel', id: null }, 'sem endereço abre o painel'],
    ['#', { tela: 'painel', id: null }, 'só o # abre o painel'],
    ['#/', { tela: 'painel', id: null }, '#/ abre o painel'],
    ['#/painel', { tela: 'painel', id: null }, '#/painel'],
    ['#/pessoas', { tela: 'pessoas', id: null }, '#/pessoas abre a lista'],
    ['#/pessoas/', { tela: 'pessoas', id: null }, 'barra no fim não muda a tela'],
    ['#/pessoas/nova', { tela: 'formulario', id: null }, 'nova pessoa: formulário sem id'],
    ['#/pessoas/12', { tela: 'formulario', id: 12 }, 'edição: formulário com o id como número'],
    ['#/pessoas/abc', { tela: 'painel', id: null }, 'id que não é número cai no painel'],
    ['#/pessoas/0', { tela: 'painel', id: null }, 'id zero não existe'],
    ['#/pessoas/-3', { tela: 'painel', id: null }, 'id negativo não existe'],
    ['#/pessoas/12/extra', { tela: 'painel', id: null }, 'caminho comprido demais cai no painel'],
    ['#/outra-coisa', { tela: 'painel', id: null }, 'tela desconhecida cai no painel'],
  ];

  casos.forEach(([hash, esperado, descricao]) => afirmarIgual(esperado, lerRota(hash), descricao));

  afirmarIgual('#/pessoas/12', rotaDeEdicao(12), 'rotaDeEdicao monta o endereço');
  afirmarIgual({ tela: 'formulario', id: null }, lerRota(ROTA_NOVA), 'ROTA_NOVA é lida como formulário');

  return casos.length + 2;
}
```

  (`afirmarIgual` de `frontend/tests/assertivas.js` já compara objetos por conteúdo.)
  Registrar em `rodar.js`: `['rotas', testeRotas]`.

- [ ] **Step 2: Rodar e ver falhar** — `docker compose --profile testes run --rm frontend-testes` → `FALHA rotas` (módulo `rotas.js` não existe).

- [ ] **Step 3: Implementar `frontend/public/js/rotas.js`** com as exportações do bloco Interfaces. Função pura, sem tocar em `window` nem `document`. O id aceito é `^[1-9]\d*$`.

- [ ] **Step 4: Rodar e ver passar** — mesma suíte: `ok    rotas (15 casos)`, 5 grupos, 0 falha(s).

- [ ] **Step 5: Commit** — `git add frontend/public/js/rotas.js frontend/tests` · mensagem: `Etapa 1: leitura do endereço das telas (rotas.js)`.

---

### Task 2: Três telas, barra do topo e CRUD realocado

**Files:**
- Modify: `frontend/public/index.html`
- Modify: `frontend/public/css/style.css`
- Create: `frontend/public/js/ui/navegacao.js`
- Create: `frontend/public/js/ui/painel.js`
- Modify: `frontend/public/js/ui.js` (reexportar os dois módulos novos)
- Modify: `frontend/public/js/ui/formulario.js`
- Modify: `frontend/public/js/app.js`

**Interfaces:**
- Consumes: `lerRota`, `ROTA_PAINEL`, `ROTA_PESSOAS`, `ROTA_NOVA`, `rotaDeEdicao` da tarefa 1; `pessoasApi` de `api.js` (sem mudança).
- Produces (para as próximas etapas):
  - `ui/navegacao.js`: `mostrarTela(tela: 'painel' | 'pessoas' | 'formulario'): void` — deixa visível só a `<section data-tela="…">` pedida, marca o link do menu com `aria-current="page"` e ajusta `document.title`.
  - `ui/painel.js`: `renderizarPainel({ total: number | null }): void` — `null` mostra "–".
  - Marcação: `<section data-tela="painel|pessoas|formulario">`; links do menu com `data-link-tela="painel|pessoas"`; a área `#mensagem` fica **fora** das seções, logo abaixo da barra, para a mensagem de sucesso sobreviver à troca de tela.

**O que muda em cada arquivo**

`index.html`
- Cabeçalho vira uma barra horizontal: título "Cadastro de Pessoas" à esquerda; à direita, `<nav>` com os links `Painel` (`#/painel`), `Pessoas` (`#/pessoas`) e o botão-link `+ Nova pessoa` (`#/pessoas/nova`).
- `#mensagem` sobe para o início do `<main>`.
- Três seções: **painel** (um cartão com `#painel-total` e a legenda "pessoas cadastradas"), **pessoas** (a tabela atual, com cabeçalho "Pessoas" e contador) e **formulario** (o formulário atual, sem alteração de campos).
- O texto do estado vazio passa a ser: "Nenhuma pessoa cadastrada ainda. Use “Nova pessoa” para começar."

`style.css`
- `.topo` vira barra fixa de altura baixa (flex, título à esquerda e menu à direita), fundo `--cor-primaria`; link ativo (`[aria-current="page"]`) com sublinhado/realce; `+ Nova pessoa` como botão branco com texto azul.
- `.conteudo` deixa de usar margem negativa.
- Cartão do painel: número grande em azul, legenda em `--cor-texto-suave`. Criar a grade `.painel-cartoes` (`repeat(auto-fit, minmax(180px, 1fr))`) já pensando nos cartões da etapa 6.
- Abaixo de 600 px a barra quebra em duas linhas (título em cima, menu embaixo).

`ui/formulario.js`
- `limparFormulario()` e `iniciarEdicao()` deixam de esconder/mostrar `#botao-cancelar` (agora sempre visível, com o texto "Cancelar") e `iniciarEdicao()` deixa de chamar `scrollIntoView`.
- `aoCancelarEdicao` é renomeada para `aoCancelar`.

`app.js`
- `iniciar()` registra `hashchange` e chama o mesmo tratador uma vez na carga.
- Tratador: `lerRota(location.hash)` → `ui.mostrarTela(tela)` → carrega a tela:
  - `painel`: `pessoasApi.listar()` e `ui.renderizarPainel({ total: lista.length })`; em erro, `renderizarPainel({ total: null })` e `tratarErro`.
  - `pessoas`: `carregarPessoas()` (como hoje).
  - `formulario` sem id: `ui.limparFormulario()`.
  - `formulario` com id: `ui.limparFormulario()`, depois `pessoasApi.buscar(id)` e `ui.iniciarEdicao(pessoa)`; em erro, `tratarErro` e `location.hash = ROTA_PESSOAS`.
- **Guarda contra resposta atrasada:** um contador de navegação incrementado a cada troca; depois de cada `await`, o tratador só pinta se o contador ainda for o dele.
- "Editar" na tabela passa a fazer `location.hash = rotaDeEdicao(id)`.
- Salvar com sucesso: exibe a mensagem de sucesso e vai para `ROTA_PESSOAS` (a lista recarrega pela própria navegação). "Cancelar" vai para `ROTA_PESSOAS` sem mensagem.
- Trocar de tela limpa mensagens de **erro** e de **info**, mas não a de sucesso recém-exibida.
- Excluir continua na lista, com confirmação.

- [ ] **Step 1: Reestruturar `index.html` e `style.css`** conforme acima.
- [ ] **Step 2: Criar `ui/navegacao.js` e `ui/painel.js`** e reexportar em `ui.js`.
- [ ] **Step 3: Ajustar `ui/formulario.js` e reescrever a orquestração em `app.js`** conforme acima.
- [ ] **Step 4: Rodar as suítes** — `frontend-testes`: 5 grupos, 0 falha(s) (o grupo `formulário` continua com 9 casos: a máscara não mudou). Com `docker compose up --build -d` no ar: `unidade` e `testes` sem falhas (backend intocado).
- [ ] **Step 5: Conferir no navegador** em `http://127.0.0.1:8080`:
  1. abre no painel, com o total certo e "Painel" marcado no menu;
  2. "Pessoas" mostra a tabela; "+ Nova pessoa" mostra o formulário vazio;
  3. cadastrar → volta para a lista com "Pessoa cadastrada com sucesso." e a pessoa na tabela;
  4. "Editar" → endereço vira `#/pessoas/{id}`, formulário preenchido; salvar → lista atualizada;
  5. recarregar a página em `#/pessoas/{id}` continua na edição (Review Focus 4);
  6. `#/pessoas/999999` → mensagem "Pessoa não encontrada." e volta para a lista (Review Focus 2);
  7. `#/qualquer-coisa` → painel (Review Focus 1);
  8. abrir `#/pessoas/{id}` e clicar logo em "+ Nova pessoa" → formulário fica vazio (Review Focus 3);
  9. com o backend parado (`docker compose stop backend`), o painel mostra "–" e a mensagem de erro (Review Focus 5); religar depois;
  10. clique duplo em "Cadastrar" continua disparando um `POST` só;
  11. largura de celular (375 px): barra em duas linhas, nada cortado;
  12. console do navegador sem erros.
- [ ] **Step 6: Commit** — `git add frontend/public` · mensagem: `Etapa 1: três telas, menu no topo e CRUD realocado`.

---

## Fora desta etapa

Números reais do painel além do total (etapa 6), colunas novas da lista e filtro (etapas 2 e 3), README e checklist manual (etapa 7).
