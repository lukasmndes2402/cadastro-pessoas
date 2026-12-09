# Cadastro completo de pessoas — spec

Data: 2026-12-09

## 1. Intenção

Transformar o CRUD de pessoas do livro *Programação Web, Padrões e SOLID* num **cadastro completo
de pessoas**: endereço com CEP automático, vários contatos, categorias, nascimento/idade e um painel
de números. É um trabalho de faculdade; um colega já entregou ao mesmo professor um sistema de
clínica (médicos, agenda, tema escuro roxo, menu lateral, login, MySQL). Este trabalho precisa ser
claramente outro caminho, e o professor avalia a arquitetura do livro.

## 2. Objetivos, não-objetivos e o que seria fracasso

**Objetivos**

- Endereço por pessoa, com CEP que preenche rua, bairro, cidade e estado pelo ViaCEP, e
  preenchimento manual quando a consulta falha.
- Vários telefones e e-mails por pessoa, com um principal de cada tipo.
- Categorias cliente, fornecedor e funcionário (uma ou mais por pessoa) e filtro na lista.
- Data de nascimento e idade.
- Painel: total de pessoas, por categoria, por estado, por cidade e aniversariantes do mês.
- Três telas (Painel, Pessoas, formulário) com menu horizontal no topo, tema claro e azul.
- Dados de demonstração fictícios.

**Não-objetivos:** login, paginação, busca por nome, mais de um endereço por pessoa, troca de
banco, histórico de alterações, importação/exportação.

**Seria fracasso, mesmo funcionando:** parecer com o trabalho do colega (tema escuro, roxo, menu
lateral); teste que depende de internet; uso de `innerHTML`; SQL fora do repositório ou HTTP dentro
do serviço; `docker compose up --build` deixar de subir tudo.

## 3. Restrições

- Sem framework e sem dependências (nem Composer, nem npm install).
- Camadas do livro: `Router → Controller → Service → Repository → PDO (SQLite)`. O `Bootstrap`
  continua sendo o único lugar que instancia implementações concretas.
- DOM só com `createElement` e `textContent`.
- Testes antes do código, no mini-runner do projeto (`afirmar`, `afirmarIgual`, `capturar`).
  As três suítes (`unidade`, `testes`, `frontend-testes`) ficam verdes ao fim de cada etapa.
- Toda consulta nova do repositório entra no contrato e passa nas duas implementações
  (`PdoPessoaRepository` e `PessoaRepositoryEmMemoria`).
- Cada etapa termina funcionando, testada e commitada. O plano de cada etapa é mostrado antes de
  ser implementado.

## 4. Formas de construir consideradas

| | Como | Troca |
|---|---|---|
| **A (escolhida)** | A API guarda tudo em tabelas próprias e calcula filtro e painel; o navegador consulta o ViaCEP direto | Painel passa pelas camadas do livro; nenhum teste precisa de internet |
| B | Igual à A, mas o CEP passa por uma rota `GET /cep/{cep}` da API | Mais uma rota nas camadas, porém o container passa a depender de internet e há dois pontos de falha para tratar |
| C | A API só devolve a lista; filtro e painel calculados no navegador | Menos backend, mas esvazia a parte que o professor avalia |

Escolhida a **A** pelo autor do trabalho, por recomendação: mostra as camadas trabalhando e mantém
a falha do ViaCEP num lugar só (o navegador), onde o preenchimento manual acontece.

## 5. Dados

### 5.1 Banco (SQLite)

`pessoas` ganha colunas, todas anuláveis para não quebrar cadastros antigos:
`data_nascimento` (`AAAA-MM-DD`), `cep` (8 dígitos), `logradouro`, `numero`, `complemento`,
`bairro`, `cidade`, `uf`.

Tabelas novas:

```sql
CREATE TABLE IF NOT EXISTS contatos (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    pessoa_id INTEGER NOT NULL REFERENCES pessoas(id) ON DELETE CASCADE,
    tipo      TEXT NOT NULL CHECK (tipo IN ('telefone', 'email')),
    valor     TEXT NOT NULL,
    principal INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS pessoa_categorias (
    pessoa_id INTEGER NOT NULL REFERENCES pessoas(id) ON DELETE CASCADE,
    categoria TEXT NOT NULL CHECK (categoria IN ('cliente', 'fornecedor', 'funcionario')),
    PRIMARY KEY (pessoa_id, categoria)
);
```

- `Database/Connection` já liga `PRAGMA foreign_keys = ON`. O banco em memória dos testes
  (`bancoEmMemoria()` em `tests/unidade.php`) monta o PDO por conta própria e precisa ligar também,
  senão o `ON DELETE CASCADE` não é exercitado no contrato.
- **Banco já existente:** `bin/init-db.php` acrescenta as colunas que faltarem (consulta
  `PRAGMA table_info` e roda `ALTER TABLE ... ADD COLUMN`), sem apagar dados. Rodar duas vezes não
  muda nada.
- Criar, atualizar e remover uma pessoa gravam pessoa, contatos e categorias **numa transação**.
  Atualizar substitui os contatos e categorias anteriores pelos enviados.

### 5.2 Domínio

- `Pessoa` continua imutável e passa a carregar nascimento, `Endereco` (ou nulo), lista de
  `Contato` e lista de categorias.
- `Categoria`: os três valores válidos num lugar só (enum).
- `Relogio` (interface com "hoje") + `RelogioDoSistema` (fuso `America/Sao_Paulo`). Os testes usam
  um relógio fixo. Idade e aniversariantes sempre recebem a data pelo relógio, nunca chamam
  `date()` direto.
- A idade é calculada, nunca gravada.

## 6. API

### 6.1 Rotas

| Método | Rota | O que muda |
|---|---|---|
| `GET` | `/pessoas` | aceita `?categoria=cliente\|fornecedor\|funcionario`; valor desconhecido → `422` com `fields.categoria` |
| `GET` | `/pessoas/{id}` | devolve o formato novo |
| `POST`, `PUT` | `/pessoas`, `/pessoas/{id}` | aceitam e validam os campos novos |
| `DELETE` | `/pessoas/{id}` | remove também contatos e categorias |
| `GET` | `/painel` | **nova** |

`Request` ganha leitura de parâmetros de consulta (`query('categoria')`). `/painel` tem seu próprio
`PainelController` e `PainelService`; o serviço depende de `PessoaRepository` e `Relogio`.
`/health` e rotas inexistentes continuam sem abrir o banco.

### 6.2 Formato de uma pessoa (entrada e saída)

```json
{
  "id": 1,
  "nome": "Maria da Silva",
  "cpf": "52998224725",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva",
  "data_nascimento": "1990-05-12",
  "idade": 36,
  "endereco": {
    "cep": "01001000", "logradouro": "Praça da Sé", "numero": "100",
    "complemento": "", "bairro": "Sé", "cidade": "São Paulo", "uf": "SP"
  },
  "contatos": [
    { "tipo": "telefone", "valor": "11988887777", "principal": true },
    { "tipo": "email", "valor": "maria@exemplo.com", "principal": true }
  ],
  "categorias": ["cliente", "funcionario"]
}
```

`id` e `idade` só existem na saída. `endereco` pode ser `null`. Cadastros antigos, sem os campos
novos, saem com `data_nascimento: null`, `idade: null`, `endereco: null`, `contatos: []` e
`categorias: []`; ao serem editados, passam pelas regras novas.

### 6.3 Validação (a API é a fonte da verdade)

Regras antigas (`nome`, `cpf`, `rg`, `nome_genitora`) não mudam.

| Campo | Regra | Chave do erro |
|---|---|---|
| `data_nascimento` | obrigatória; `AAAA-MM-DD`; data que existe; não futura; no máximo 130 anos atrás | `data_nascimento` |
| `categorias` | lista com pelo menos uma; só valores válidos; repetidas são unificadas | `categorias` |
| `endereco` | opcional. Ausente, `null` ou com todos os campos vazios = sem endereço. Se qualquer campo vier preenchido: `cep` (8 dígitos, com ou sem traço), `logradouro`, `numero`, `bairro`, `cidade` e `uf` (uma das 27 siglas) são obrigatórios; `complemento` é livre | `endereco.cep`, `endereco.uf`… |
| `contatos` | opcional; no máximo 5 de cada tipo. Telefone: 10 ou 11 dígitos, guardado só com dígitos. E-mail: formato válido, guardado em minúsculas, até 254 caracteres. Sem repetição do mesmo tipo e valor | `contatos.0.valor`, `contatos.1.tipo`… |
| principal | para cada tipo que tiver contatos, exatamente um marcado | `contatos` |

Os erros continuam chegando todos de uma vez no `422`, no mapa `fields`, com as chaves acima.

### 6.4 Painel

`GET /painel` → `200`:

```json
{
  "data": {
    "total": 30,
    "por_categoria": [ { "categoria": "cliente", "total": 18 }, { "categoria": "fornecedor", "total": 7 }, { "categoria": "funcionario", "total": 9 } ],
    "por_estado": [ { "uf": "SP", "total": 12 } ],
    "por_cidade": [ { "cidade": "São Paulo", "uf": "SP", "total": 8 } ],
    "mes": 12,
    "aniversariantes": [ { "id": 4, "nome": "Zeca Prado", "dia": 14, "idade_que_completa": 41 } ]
  }
}
```

- `por_categoria` sempre traz as três, mesmo com zero. A soma pode passar do total (uma pessoa
  pode ter mais de uma).
- `por_estado` e `por_cidade` ignoram quem não tem endereço; ordenados do maior para o menor,
  desempate alfabético. `por_cidade` traz as 10 maiores.
- `aniversariantes` são os do mês corrente pelo relógio, ordenados por dia e depois por nome.
- Consultas novas em `PessoaRepository`: `todos(?categoria)`, `total()`, `totalPorCategoria()`,
  `totalPorEstado()`, `totalPorCidade(limite)`, `aniversariantesDoMes(mes)`.

## 7. Site

### 7.1 Navegação

Um `index.html` só. As telas trocam pelo endereço, sem recarregar:

| Endereço | Tela |
|---|---|
| `#/painel` (padrão) | Painel |
| `#/pessoas` | Lista com filtro |
| `#/pessoas/nova` | Formulário vazio |
| `#/pessoas/12` | Formulário preenchido para editar |

A leitura do endereço é uma função pura (`#/pessoas/12` → `{ tela: 'formulario', id: 12 }`),
testada no Node. Endereço desconhecido cai no painel.

### 7.2 Telas

```
┌──────────────────────────────────────────────────────────────┐
│ Cadastro de Pessoas      Painel   Pessoas   [+ Nova pessoa]  │  barra azul
└──────────────────────────────────────────────────────────────┘

PAINEL
┌─────────┐ ┌──────────┐ ┌─────────────┐ ┌──────────────┐
│ 30      │ │ 18       │ │ 7           │ │ 9            │
│ pessoas │ │ clientes │ │ fornecedores│ │ funcionários │
└─────────┘ └──────────┘ └─────────────┘ └──────────────┘
Por estado            Por cidade             Aniversariantes de dezembro
SP ████████ 12        São Paulo/SP ████ 8    14  Zeca Prado (faz 41)
RJ ████ 6             Rio/RJ ██ 4            22  Ana Clara (faz 29)

PESSOAS
[Todas] [Clientes] [Fornecedores] [Funcionários]         30 pessoas
Nome            Idade  Cidade/UF      Categorias      Contato principal   Ações
Maria da Silva  36     São Paulo/SP   Cliente Func.   (11) 98888-7777     Editar Excluir

FORMULÁRIO
Dados pessoais:  Nome · CPF · RG · Nome da genitora · Nascimento (36 anos)
Categorias:      [x] Cliente  [ ] Fornecedor  [x] Funcionário
Endereço:        CEP [01001-000] Buscando… · Rua · Número · Complemento · Bairro · Cidade · UF
Contatos:        Telefones  (o) (11) 98888-7777 [remover]   [+ telefone]
                 E-mails    (o) maria@exemplo.com [remover]  [+ e-mail]
[Salvar] [Cancelar]
```

- As barras do painel são `div`s com largura proporcional; nenhuma biblioteca de gráfico.
- O filtro da lista chama `GET /pessoas?categoria=…`; "Todas" chama sem parâmetro.
- Salvar com sucesso volta para a lista com a mensagem de sucesso. Excluir continua pedindo
  confirmação.
- Erros da API com chave `contatos.1.valor` ou `endereco.cep` aparecem junto do campo certo.
- A trava de envio duplo e a máscara de CPF com cursor preservado continuam como estão.

### 7.3 CEP

- Módulo `cep.js` com `fetch` injetável, no molde do `api.js`. Consulta
  `https://viacep.com.br/ws/{cep}/json/` quando o campo chega a 8 dígitos.
- Sucesso: preenche rua, bairro, cidade e UF e põe o foco no número. Os campos **nunca ficam
  travados**: o que veio do ViaCEP pode ser corrigido à mão.
- Três falhas distintas, cada uma com sua mensagem sob o campo, e em todas o formulário segue
  utilizável: CEP não encontrado; serviço fora do ar ou resposta inválida; demora maior que 5 s
  (a consulta é cancelada).
- Uma resposta atrasada de um CEP antigo não sobrescreve o que o usuário digitou depois.
- Nenhum teste chama o ViaCEP de verdade.

### 7.4 Visual

Tema claro: fundo cinza muito claro, cartões brancos, azul como cor principal (barra do topo,
botão primário, link ativo, barras do painel). Categorias aparecem como etiquetas. Layout
responsivo: em tela estreita a barra quebra em duas linhas e as tabelas rolam na horizontal.

## 8. Dados de demonstração

Cerca de 30 pessoas fictícias, inseridas na subida do container **só quando a tabela `pessoas`
está vazia**, passando pelo `PessoaService` (ou seja, pelas mesmas validações). CPFs com dígitos
verificadores válidos gerados para a demonstração, e-mails em `@exemplo.com`, telefones
inventados, espalhadas por vários estados e cidades, com as três categorias e aniversários em
todos os meses (para o painel nunca aparecer vazio). `docker compose down -v` continua zerando
tudo; a variável `DEMO=0` no compose desliga a carga.

## 9. Testes

- **Unidade (PHP):** validação de cada campo novo com a mensagem exata; idade e aniversariantes
  com relógio fixo (inclusive 29 de fevereiro e virada de ano); serviço (categoria inválida no
  filtro, substituição de contatos na atualização); painel.
- **Contrato:** todas as consultas novas, rodadas nas duas implementações.
- **HTTP:** formato novo no CRUD, filtro por categoria, `422` com as chaves novas, `/painel`.
  Como a suíte roda num banco com dados, os testes de painel comparam antes e depois em vez de
  esperar números absolutos.
- **Site (Node):** leitura do endereço das telas, `cep.js` (sucesso, não encontrado, fora do ar,
  demora), máscaras de CEP e telefone, cálculo de idade, validação dos campos novos, cliente da
  API com filtro e painel.
- O DOM continua fora dos testes automáticos; cada etapa termina com uma conferência no
  navegador, e o checklist manual do README é atualizado.

## 10. Etapas

Cada uma termina funcionando, testada e commitada, com plano próprio mostrado antes.

1. **Três telas e visual novo** — navegação, barra do topo, tema azul; o CRUD atual passa a viver
   nas telas Pessoas e formulário. Painel ainda só com o total.
2. **Nascimento e idade** — coluna, relógio, validação, formulário e lista.
3. **Categorias e filtro** — tabela, validação, `?categoria=`, etiquetas e filtro na lista.
4. **Endereço e CEP** — colunas, validação, `cep.js`, bloco de endereço no formulário.
5. **Contatos** — tabela, validação, principal por tipo, bloco de contatos no formulário.
6. **Painel** — consultas, `/painel`, tela com cartões, barras e aniversariantes.
7. **Demonstração e documentação** — carga de dados fictícios, README, teste de fumaça e
   checklist manual atualizados.

## 11. Decisões do construtor (não discutidas com o autor; corrigir se não servirem)

- Navegação por `#/…` num único `index.html`.
- Um principal **por tipo** de contato; contatos são opcionais; limite de 5 por tipo.
- Endereço opcional, mas completo quando informado.
- Pelo menos uma categoria e data de nascimento obrigatórias em cadastros novos e edições.
- `rg` e `nome_genitora` permanecem obrigatórios, como no original.
- Consultas do painel dentro de `PessoaRepository`, em vez de uma interface separada, para que o
  dublê em memória e o contrato cubram tudo com os mesmos dados.
- Fuso `America/Sao_Paulo` para "hoje".
- Trabalho feito no ramo `cadastro-completo`, um commit por etapa.

## 12. Fica a critério de quem implementa

Nomes de arquivos e classes além dos citados, divisão dos módulos de tela, tons exatos de azul,
textos das mensagens (em português, no tom das atuais) e a lista concreta das pessoas fictícias.
