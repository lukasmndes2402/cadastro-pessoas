# Etapa 3 — Categorias e filtro: plano de implementação

**Goal:** Cada pessoa é cliente, fornecedor e/ou funcionário; a lista filtra por categoria.

**Architecture:** As categorias ficam numa tabela própria (`pessoa_categorias`), gravadas junto com a pessoa numa transação. Os três valores válidos moram num enum do domínio. O filtro é um parâmetro de `GET /pessoas`, validado no serviço e resolvido no repositório.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seções 5, 6.1 a 6.3, 7.2)

## Global Constraints

As mesmas das etapas anteriores.

## Review Focus

1. **Categoria repetida ou fora de ordem** (`["funcionario","cliente","cliente"]`): gravada uma vez só e devolvida sempre na ordem cliente, fornecedor, funcionário. Teste em `grupos/validacao.php` e no contrato.
2. **`categorias` que não é lista** (texto, número, objeto, lista com itens que não são texto): `422` com erro em `categorias`, nunca erro 500. Teste em `grupos/validacao.php`.
3. **Atualizar tirando uma categoria:** a antiga some do banco e do filtro. Teste no contrato.
4. **Excluir a pessoa:** não sobra linha órfã em `pessoa_categorias`. Teste em `grupos/repositorioPdo.php`.
5. **Filtro com valor desconhecido ou vazio** (`?categoria=xyz`, `?categoria=`): desconhecido → `422` em `fields.categoria`; vazio = sem filtro. Teste em `grupos/servico.php` e na suíte HTTP.
6. **Falha no meio da gravação:** se as categorias não puderem ser gravadas, a pessoa também não fica. Teste em `grupos/repositorioPdo.php`.

---

### Task 1: Backend

**Files**
- Create: `src/Domain/Categoria.php`, `tests/grupos/repositorioPdo.php`
- Modify: `database/schema.sql`, `Domain/Pessoa.php`, `Domain/PessoaValidator.php`, `Repository/PessoaRepository.php`, `Repository/PdoPessoaRepository.php`, `Service/PessoaService.php`, `Http/Request.php`, `Http/PessoaPresenter.php`, `Controller/PessoaController.php`, `Routes.php`
- Modify (testes): `repositorioEmMemoria.php`, `contrato.php`, `unidade.php`, `grupos/validacao.php`, `grupos/servico.php`, `grupos/rotas.php`, `apoioHttp.php`, `casos/crud.php`, `rodar.php`

**Interfaces**
- `enum Categoria: string { Cliente = 'cliente'; Fornecedor = 'fornecedor'; Funcionario = 'funcionario'; }` com `Categoria::valores(): string[]` (ordem canônica) e `Categoria::normalizar(array $valores): string[]` (sem repetição, na ordem canônica).
- `Pessoa::__construct(..., ?string $dataNascimento = null, array $categorias = [])`; `categorias(): string[]`.
- `PessoaRepository::todos(?string $categoria = null): array`.
- `PessoaService::listar(?string $categoria = null): array` — `null` ou `''` = todas; valor desconhecido → `ValidationException(['categoria' => ...])`.
- `Request::query(string $nome): ?string`.
- `PessoaController::index(Request $request)`.
- Saída da pessoa ganha `categorias: string[]`.

**Mensagens**
- `categorias` ausente, vazia ou que não é lista: `Escolha pelo menos uma categoria.`
- item desconhecido (em `categorias` ou no filtro): `Categoria inválida. Use cliente, fornecedor ou funcionario.`

**Steps:** testes primeiro (falhando) → implementar → unidade verde → reconstruir e rodar HTTP → commit `Etapa 3: categorias e filtro na API`.

### Task 2: Site

**Files**
- Create: `js/categorias.js`, `js/ui/filtro.js`, `tests/grupos/categorias.js`
- Modify: `js/api.js`, `js/validador.js`, `js/ui.js`, `js/ui/formulario.js`, `js/ui/tabela.js`, `js/app.js`, `index.html`, `css/style.css`, `tests/grupos/api.js`, `tests/grupos/validacao.js`, `tests/rodar.js`

**Interfaces**
- `categorias.js`: `CATEGORIAS` (`[{ valor, rotulo, plural }]`) e `rotuloDaCategoria(valor)`.
- `pessoasApi.listar({ categoria } = {})` → `GET /pessoas` ou `GET /pessoas?categoria=…`.
- `ui/filtro.js`: `configurarFiltro(aoMudar)`, `marcarFiltro(valor)`.

**Tela**
- Formulário: bloco "Categorias" com três caixas de marcar; erro da API ou do navegador aparece sob o bloco.
- Lista: botões `Todas · Clientes · Fornecedores · Funcionários` acima da tabela; coluna `Categorias` com etiquetas. Com filtro e sem resultado: "Nenhuma pessoa nesta categoria."
- O filtro escolhido se mantém ao voltar do formulário para a lista.

**Steps:** testes primeiro → implementar → suíte do front verde → conferir no navegador → commit `Etapa 3: categorias e filtro no site`.
