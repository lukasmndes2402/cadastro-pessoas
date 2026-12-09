# Etapa 2 — Nascimento e idade: plano de implementação

**Goal:** Cada pessoa tem data de nascimento; a API devolve a idade calculada e o site mostra as duas.

**Architecture:** A data entra como coluna de `pessoas` e campo da entidade. "Hoje" vem de um `Relogio` injetado, para que validação e idade sejam testáveis com data fixa. A idade nunca é gravada.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seções 5, 6.2, 6.3)

## Global Constraints

As mesmas da etapa 1: sem framework, camadas do livro, DOM só com `createElement`/`textContent`, teste antes do código, três suítes verdes, `docker compose up --build` subindo.

## Review Focus

1. **Nascido em 29/02:** em ano não bissexto a idade vira no dia 1º de março. Teste em `grupos/idade.php` e `grupos/datas.js`.
2. **Aniversário hoje e amanhã:** a idade muda exatamente no dia. Mesmos testes.
3. **Data que não existe** (`2023-02-30`, `2023-13-01`) e formato errado (`12/05/1990`): recusadas com mensagem própria. Teste em `grupos/validacao.php`.
4. **Banco antigo** (volume criado antes desta etapa): a subida acrescenta a coluna sem apagar ninguém; quem não tem data sai com `data_nascimento: null` e `idade: null`. Teste em `grupos/esquema.php`.
5. **Fuso:** "hoje" é o dia em São Paulo, não em UTC (às 22h de Brasília já é amanhã em UTC). Teste em `grupos/idade.php`.

---

### Task 1: Backend

**Files**
- Create: `backend/src/Domain/Relogio.php`, `backend/src/Domain/RelogioDoSistema.php`, `backend/src/Database/Esquema.php`
- Create: `backend/tests/relogioFixo.php`, `backend/tests/grupos/idade.php`, `backend/tests/grupos/esquema.php`
- Modify: `Domain/Pessoa.php`, `Domain/PessoaValidator.php`, `Repository/PdoPessoaRepository.php`, `Http/PessoaPresenter.php`, `Controller/PessoaController.php`, `Service/PessoaService.php`, `Bootstrap.php`, `bin/init-db.php`, `database/schema.sql`
- Modify (testes): `tests/unidade.php`, `tests/contrato.php`, `tests/grupos/validacao.php`, `tests/grupos/servico.php`, `tests/apoioHttp.php`, `tests/casos/crud.php`

**Interfaces (o que as próximas etapas usam)**
- `interface Relogio { public function hoje(): DateTimeImmutable; }` — meia-noite do dia corrente.
- `RelogioDoSistema` — fuso `America/Sao_Paulo`; aceita um "agora" opcional no construtor para teste.
- `RelogioFixo(string $data)` — dublê em `tests/relogioFixo.php`.
- `Pessoa::__construct(?int $id, string $nome, Cpf $cpf, string $rg, string $nomeGenitora, ?string $dataNascimento = null)`; `dataNascimento(): ?string` (`AAAA-MM-DD`); `idadeEm(DateTimeImmutable $hoje): ?int`.
- `PessoaValidator::__construct(Relogio $relogio = new RelogioDoSistema())`.
- `PessoaPresenter::toArray(Pessoa $pessoa, DateTimeImmutable $hoje): array` — acrescenta `data_nascimento` e `idade`.
- `PessoaController::__construct(PessoaService $service, Relogio $relogio)`.
- `Esquema::aplicar(PDO $pdo): void` — roda `schema.sql` e acrescenta as colunas que faltarem em `pessoas` (lista de colunas novas num lugar só). Usado por `bin/init-db.php` e pelo banco em memória dos testes.

**Mensagens de `data_nascimento`** (as mesmas no navegador)
- vazia: `A data de nascimento é obrigatória.`
- fora de `AAAA-MM-DD`: `A data de nascimento deve estar no formato AAAA-MM-DD.`
- dia que não existe: `A data de nascimento não existe no calendário.`
- depois de hoje: `A data de nascimento não pode estar no futuro.`
- mais de 130 anos atrás: `A data de nascimento não pode ser de mais de 130 anos atrás.`

**Steps**
- [ ] Escrever os testes novos e ajustar os existentes (dados válidos passam a ter `data_nascimento`; "todos os campos errados" passa a listar cinco chaves).
- [ ] Rodar `php backend/tests/unidade.php` e ver falhar.
- [ ] Implementar até a unidade passar.
- [ ] Ajustar e rodar a suíte HTTP contra o container reconstruído.
- [ ] Commit: `Etapa 2: data de nascimento e idade na API`.

### Task 2: Site

**Files**
- Create: `frontend/public/js/datas.js`, `frontend/tests/grupos/datas.js`
- Modify: `js/validador.js`, `js/ui/formulario.js`, `js/ui/tabela.js`, `index.html`, `css/style.css`, `tests/grupos/validacao.js`, `tests/rodar.js`

**Interfaces**
- `datas.js`: `hojeIso(agora = new Date()): string`, `calcularIdade(nascimentoIso, hojeIso): number | null`, `formatarData(iso): string` (`dd/mm/aaaa`; vazio para nulo).
- `validarPessoa(dados, { hoje = hojeIso() } = {})`.

**Tela**
- Formulário: campo `Data de nascimento` (`<input type="date">`, com `max` = hoje) e, ao lado do rótulo, a idade calculada enquanto se digita ("36 anos").
- Lista: colunas `Nome · CPF · Nascimento · Idade · Ações`. RG e genitora saem da lista e continuam no formulário. Cadastro antigo sem data mostra "–".

**Steps**
- [ ] Testes de `datas.js` e da validação nova; rodar e ver falhar.
- [ ] Implementar; suíte do front verde.
- [ ] Conferir no navegador: cadastrar com data, ver idade na lista, editar, data futura recusada.
- [ ] Commit: `Etapa 2: nascimento e idade no site`.
