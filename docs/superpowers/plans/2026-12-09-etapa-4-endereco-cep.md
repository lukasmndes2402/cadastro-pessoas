# Etapa 4 — Endereço e CEP: plano de implementação

**Goal:** Cada pessoa pode ter um endereço; digitar o CEP preenche rua, bairro, cidade e estado pelo ViaCEP, e o preenchimento manual funciona quando a consulta falha.

**Architecture:** O endereço são colunas de `pessoas` e um objeto de valor `Endereco` na entidade. A consulta ao ViaCEP acontece só no navegador (`cep.js`, com `fetch` injetável); a API apenas valida e guarda. Nenhum teste chama o ViaCEP.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seções 5, 6.2, 6.3, 7.3)

## Global Constraints

As mesmas das etapas anteriores.

## Review Focus

1. **Resposta atrasada de um CEP antigo:** o usuário digita um CEP, corrige para outro antes de a resposta chegar; a primeira resposta não pode preencher nada. Teste em `grupos/cep.js`.
2. **ViaCEP fora do ar, lento ou devolvendo lixo** (erro de rede, HTTP 500, corpo que não é JSON, demora maior que 5 s): mensagem sob o CEP e campos livres para digitar; nunca formulário travado. Teste em `grupos/cep.js`.
3. **CEP que não existe** (`{"erro": true}` ou `"erro": "true"`): mensagem própria, diferente de "fora do ar". Teste em `grupos/cep.js`.
4. **CEP genérico de cidade** (ViaCEP devolve rua e bairro vazios): preenche cidade e UF e não apaga o que o usuário já digitou em rua e bairro. Teste em `grupos/cep.js`.
5. **Endereço pela metade** (só CEP, só cidade): `422` apontando cada campo que falta, com chave `endereco.campo`. Teste em `grupos/endereco.php`.
6. **Tirar o endereço numa edição:** todos os campos vazios gravam `endereco: null` e limpam as colunas. Teste no contrato.
7. **`endereco` que não é objeto** (texto, número, lista): `422` em `endereco`, nunca 500. Teste em `grupos/endereco.php`.

---

### Task 1: Backend

**Files**
- Create: `src/Domain/Endereco.php`, `src/Domain/Uf.php`, `tests/grupos/endereco.php`
- Modify: `database/schema.sql`, `Database/Esquema.php`, `Domain/Pessoa.php`, `Domain/PessoaValidator.php`, `Repository/PdoPessoaRepository.php`, `Service/PessoaService.php`, `Http/PessoaPresenter.php`
- Modify (testes): `unidade.php`, `contrato.php`, `apoioHttp.php`, `casos/crud.php`, `rodar.php`

**Interfaces**
- `Endereco(string $cep, string $logradouro, string $numero, string $complemento, string $bairro, string $cidade, string $uf)` — somente leitura; `Endereco::deArray(array): self` e `paraArray(): array` com as sete chaves.
- `Uf::SIGLAS` (as 27) e `Uf::existe(string): bool`.
- `Pessoa::__construct(..., array $categorias = [], ?Endereco $endereco = null)`; `endereco(): ?Endereco`.
- Validador: `dados()['endereco']` é `null` ou o array das sete chaves, com `cep` só dígitos e `uf` em maiúsculas.
- Saída da pessoa ganha `endereco` (`null` ou objeto).

**Regras e mensagens** (chave `endereco.<campo>`)
- Sem endereço: `endereco` ausente, `null` ou com todos os campos vazios.
- `endereco` que não é objeto: chave `endereco`, `Endereço inválido.`
- `cep`: `O CEP é obrigatório.` · `O CEP deve conter 8 dígitos.`
- `logradouro` (até 120): `O logradouro é obrigatório.`
- `numero` (até 10): `O número é obrigatório.`
- `bairro` (até 80): `O bairro é obrigatório.`
- `cidade` (até 80): `A cidade é obrigatória.`
- `uf`: `O estado é obrigatório.` · `Estado inválido. Use a sigla com duas letras, como SP.`
- `complemento` (até 60), opcional.
- Tamanho: `O <campo> deve ter no máximo N caracteres.` (`A cidade deve ter…`).

### Task 2: Site

**Files**
- Create: `js/cep.js`, `js/ufs.js`, `tests/grupos/cep.js`
- Modify: `js/validador.js`, `js/ui/formulario.js`, `js/ui/tabela.js`, `js/app.js`, `index.html`, `css/style.css`, `tests/grupos/validacao.js`, `tests/rodar.js`

**Interfaces de `cep.js`**
- `formatarCep(valor): string` → `00000-000`.
- `class CepError extends Error { tipo: 'nao_encontrado' | 'indisponivel' | 'tempo_esgotado' }`.
- `criarCepApi({ fetchImpl, baseUrl = 'https://viacep.com.br/ws', tempoLimiteMs = 5000 })` → `{ buscar(cep): Promise<{ logradouro, bairro, cidade, uf }> }`.
- `criarConsultaDeCep({ cepApi, aoIniciar, aoPreencher, aoFalhar })` → `consultar(valorDoCampo)`: só consulta com 8 dígitos, não repete o CEP que acabou de consultar e descarta resposta que não é mais do CEP atual.
- `mensagemDoErroDeCep(tipo): string`.

**Tela**
- Bloco "Endereço" no formulário: CEP (com máscara e linha de situação: "Buscando endereço…", "Endereço preenchido. Confira e complete o número." ou a mensagem de falha), Logradouro, Número, Complemento, Bairro, Cidade e UF (lista com as 27 siglas).
- Os campos nunca ficam desabilitados. Sucesso leva o foco ao número.
- Lista: coluna `Cidade/UF` no lugar de `Nascimento` (a data continua no formulário).

**Steps (as duas tarefas):** testes primeiro, vistos falhando → implementar → suítes verdes → conferir no navegador (incluindo CEP inexistente e ViaCEP bloqueado) → commit por tarefa.
