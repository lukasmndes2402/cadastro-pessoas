# Etapa 5 — Contatos: plano de implementação

**Goal:** Cada pessoa pode ter vários telefones e e-mails, com um principal de cada tipo.

**Architecture:** Os contatos ficam na tabela `contatos`, gravados com a pessoa na mesma transação das categorias. `Contato` é um objeto de valor do domínio. No site, a lista de contatos do formulário é um estado manipulado por funções puras (`contatos.js`), e a tela só desenha esse estado.

**Spec:** `docs/superpowers/specs/2026-12-09-cadastro-completo-design.md` (seções 5, 6.2, 6.3, 7.2)

## Global Constraints

As mesmas das etapas anteriores.

## Review Focus

1. **Remover o contato principal:** o primeiro que sobrar do mesmo tipo vira principal, sem o usuário precisar marcar. Teste em `grupos/contatos.js`.
2. **Linha em branco esquecida** (clicou em "+ telefone" e não digitou): é descartada no envio, e os erros continuam apontando a linha certa. Teste em `grupos/contatos.js`.
3. **Mesmo telefone escrito de dois jeitos** (`(11) 98888-7777` e `11988887777`) ou e-mail com maiúsculas diferentes: contam como repetidos. Teste em `grupos/contatos.php`.
4. **Nenhum ou dois principais do mesmo tipo** vindos direto pela API: `422` em `contatos`. Teste em `grupos/contatos.php`.
5. **`contatos` malformado** (texto, objeto, item que não é objeto, tipo desconhecido, `principal` como texto `"false"`): `422`, nunca 500; `"false"` não vale como verdadeiro. Teste em `grupos/contatos.php`.
6. **Sexto contato do mesmo tipo:** recusado pela API e o botão de adicionar some no site. Testes nos dois lados.
7. **Atualizar e excluir:** contatos antigos são substituídos, e nada fica órfão. Testes no contrato e em `grupos/repositorioPdo.php`.

---

### Task 1: Backend

**Files**
- Create: `src/Domain/Contato.php`, `tests/grupos/contatos.php`
- Modify: `database/schema.sql`, `Domain/Pessoa.php`, `Domain/PessoaValidator.php`, `Repository/PdoPessoaRepository.php`, `Service/PessoaService.php`, `Http/PessoaPresenter.php`
- Modify (testes): `unidade.php`, `contrato.php`, `grupos/repositorioPdo.php`, `casos/crud.php`, `rodar.php`

**Interfaces**
- `Contato(string $tipo, string $valor, bool $principal)`; `Contato::TELEFONE = 'telefone'`, `Contato::EMAIL = 'email'`; `deArray`, `paraArray` (`tipo`, `valor`, `principal`).
- `Pessoa::__construct(..., ?Endereco $endereco = null, array $contatos = [])`; `contatos(): Contato[]` na ordem em que foram informados.
- Validador: `dados()['contatos']` é uma lista de `['tipo', 'valor', 'principal']`, telefone só com dígitos e e-mail em minúsculas.
- Saída da pessoa ganha `contatos` (lista, possivelmente vazia).

**Regras e mensagens**
- `contatos` ausente, `null` ou `[]`: sem contatos. Não é lista: `contatos` → `Contatos inválidos.`
- Item que não é objeto: `contatos.N` → `Contato inválido.`
- `contatos.N.tipo`: `Tipo de contato inválido. Use telefone ou email.`
- `contatos.N.valor`, telefone: `O telefone é obrigatório.` · `O telefone deve ter 10 ou 11 dígitos, com DDD.`
- `contatos.N.valor`, e-mail: `O e-mail é obrigatório.` · `O e-mail informado é inválido.` · `O e-mail deve ter no máximo 254 caracteres.`
- Repetido (mesmo tipo e valor já normalizados): `contatos.N.valor` do segundo → `Este contato está repetido.`
- `contatos` (uma mensagem, nesta prioridade): `Informe no máximo 5 telefones e 5 e-mails.` · `Marque um telefone como principal.` · `Marque só um telefone como principal.` · `Marque um e-mail como principal.` · `Marque só um e-mail como principal.`
- `principal` só é verdadeiro quando é o booleano `true`.

### Task 2: Site

**Files**
- Create: `js/contatos.js`, `js/ui/contatos.js`, `tests/grupos/contatos.js`
- Modify: `js/validador.js`, `js/ui.js`, `js/ui/formulario.js`, `js/ui/tabela.js`, `index.html`, `css/style.css`, `tests/grupos/validacao.js`, `tests/rodar.js`

**Interfaces de `contatos.js` (funções puras sobre listas de `{ tipo, valor, principal }`)**
- `LIMITE_POR_TIPO = 5`; `formatarTelefone(valor)` → `(11) 98888-7777` ou `(11) 3888-7777`.
- `adicionarContato(lista, tipo)`, `removerContato(lista, indice)`, `marcarPrincipal(lista, indice)`, `alterarValor(lista, indice, valor)`, `podeAdicionar(lista, tipo)`.
- `contatosParaEnvio(lista)` — descarta linhas em branco e garante um principal por tipo.
- `contatoPrincipal(lista, tipo)` e `textoDoContato(contato)`.

**Tela**
- Bloco "Contatos" no formulário, com duas listas (Telefones e E-mails). Cada linha: seletor "principal", campo e botão "Remover". Botões "+ Adicionar telefone" e "+ Adicionar e-mail", que somem ao chegar em cinco.
- O primeiro contato de cada tipo já nasce principal.
- Lista de pessoas: coluna `Contato principal` (telefone principal; se não houver, o e-mail principal).

**Steps (as duas tarefas):** testes primeiro, vistos falhando → implementar → suítes verdes → conferir no navegador → commit por tarefa.
