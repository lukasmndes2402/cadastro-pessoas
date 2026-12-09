# Etapa 7 — Demonstração e documentação: plano de implementação

**Goal:** O sistema sobe já com cerca de 30 pessoas fictícias, e o README, o teste de fumaça e o checklist manual descrevem o cadastro completo.

**Architecture:** `App\Demo\PessoasDeDemonstracao` guarda os dados (só arrays, no formato do corpo da API). `App\Demo\CargaDeDemonstracao` recebe `PessoaService` e `PessoaRepository`: se `total() > 0` não faz nada; senão chama `criar()` para cada pessoa, passando pelas mesmas validações. `bin/carga-demo.php` é o ponto de entrada, chamado pelo `entrypoint.sh` (e pelo `iniciar.ps1`) quando `DEMO` não é `0`.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seção 8)

## Global Constraints

As mesmas das etapas anteriores. Dados fictícios: e-mails em `@exemplo.com`, CPFs com dígitos calculados a partir de bases inventadas.

## Review Focus

1. **Banco que já tem gente:** a carga não insere nada (nem uma pessoa a mais). Teste em `grupos/demonstracao.php`.
2. **Subir duas vezes:** a segunda carga devolve 0. Mesmo teste.
3. **Dado de demonstração inválido:** todos passam pelo `PessoaService` real com o validador real; um erro de digitação nos dados quebra o teste, não a subida do container.
4. **Painel nunca vazio:** aniversariantes em todos os 12 meses, as três categorias, pelo menos 8 estados. Mesmo teste.
5. **Falha na carga não derruba a API:** o `entrypoint.sh` segue para o Apache mesmo se a carga falhar (conferido subindo o container).
6. **`DEMO=0`:** sobe vazio (conferido subindo o container).

---

### Task 1: Carga de demonstração

**Files**
- Create: `backend/src/Demo/PessoasDeDemonstracao.php`, `backend/src/Demo/CargaDeDemonstracao.php`, `backend/bin/carga-demo.php`, `backend/tests/grupos/demonstracao.php`
- Modify: `backend/docker/entrypoint.sh`, `docker-compose.yml`, `iniciar.ps1`, `backend/tests/unidade.php`

**Interfaces**
- `PessoasDeDemonstracao::todas(): list<array<string, mixed>>` — 30 itens no formato do corpo de `POST /pessoas`.
- `CargaDeDemonstracao::__construct(PessoaService, PessoaRepository)`; `executar(): int` — quantas pessoas inseriu (0 se o banco já tinha alguém).

### Task 2: Documentação e teste de fumaça

**Files**
- Modify: `README.md`, `scripts/smoke-test.sh`

- README: como executar (dados de demonstração, `DEMO=0`), telas, API (corpo novo, `?categoria=`, `/painel`), validações novas, tabelas, contagens das suítes, checklist manual.
- Teste de fumaça: corpo com os campos novos, filtro por categoria e `/painel`.

**Steps:** teste primeiro, visto falhando → implementar → três suítes verdes → `docker compose down -v && up --build` → conferir painel e lista no navegador → teste de fumaça → commit por tarefa.
