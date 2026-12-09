# Cadastro de Pessoas — CRUD didático (frontend + backend separados)

Projeto de estudo que implementa um cadastro completo de pessoas — CRUD (**C**reate, **R**ead,
**U**pdate, **D**elete) com dados pessoais, data de nascimento e idade, endereço preenchido pelo CEP,
vários telefones e e-mails, categorias (cliente, fornecedor, funcionário) e um painel com os totais.

Parte do CRUD do livro *Programação Web, Padrões e SOLID* (`nome`, `cpf`, `rg`, `nome da genitora`)
e mantém as mesmas camadas: `Router → Controller → Service → Repository`.

O objetivo é **pedagógico**: mostrar, com o mínimo de ferramentas possível, como um frontend e um backend
separados se comunicam por HTTP/JSON, e como organizar o código em camadas.

**Sem frameworks.** Nada de Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou npm.
Apenas Apache, PHP, JavaScript, HTML, CSS e Docker. (O `frontend/package.json` existe só para
declarar `type: module` e o script `npm test`; não há dependências para instalar.)

---

## 1. Stack e portas

| Camada        | Tecnologia                                 | Endereço                 |
| ------------- | ------------------------------------------ | ------------------------ |
| Frontend      | Apache `httpd:2.4-alpine` + HTML/CSS/JS    | http://localhost:8080    |
| Backend (API) | Apache + PHP 8.3 (imagem `php:8.3-apache`) | http://localhost:8081    |
| Banco         | SQLite via PDO (arquivo em volume Docker)  | interno ao backend       |

```
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP                 │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │
│  HTML + CSS + JS (ESM)   │ ◄───────────────────────  │  Router → Controller →   │
└──────────────────────────┘        JSON / erros       │  Service → Repository    │
                                                       │  → PDO → SQLite          │
                                                       └──────────────────────────┘
```

Os dois containers são independentes: o frontend **não** executa PHP e a API **não** devolve HTML.
O único contrato entre eles é a API JSON documentada abaixo.

---

## 2. Como executar

Pré-requisitos: Docker e Docker Compose.

```bash
# na raiz do projeto
docker compose up --build
```

Aguarde o backend ficar `healthy` e acesse <http://localhost:8080>.

O sistema sobe com **30 pessoas fictícias** (nomes inventados, e-mails `@exemplo.com`, CPFs gerados
para a demonstração), para o painel e a lista não aparecerem vazios. A carga só acontece quando o
banco está vazio e passa pelas mesmas validações do formulário. Para subir sem ela:

```bash
DEMO=0 docker compose up --build        # PowerShell: $env:DEMO = "0"; docker compose up --build
```

Para parar:

```bash
docker compose down          # mantém o banco (volume)
docker compose down -v       # apaga também o banco
```

Para ver logs:

```bash
docker compose logs -f backend
docker compose logs -f frontend
```

### Telas

Um único `index.html`, com três telas trocadas pelo endereço depois do `#`:

| Endereço          | Tela                                                                            |
| ----------------- | ------------------------------------------------------------------------------- |
| `#/painel`        | Total de pessoas, por categoria, por estado, por cidade e aniversariantes do mês |
| `#/pessoas`       | Lista com filtro por categoria, idade, cidade/UF e contato principal             |
| `#/pessoas/nova`  | Formulário de cadastro                                                           |
| `#/pessoas/{id}`  | O mesmo formulário, em modo de edição                                            |

No formulário, digitar o CEP consulta o [ViaCEP](https://viacep.com.br) direto do navegador e
preenche rua, bairro, cidade e estado. Se o CEP não existir ou o serviço estiver fora do ar, um aviso
aparece e os campos continuam livres para preencher à mão.

---

## 3. Estrutura do projeto

```
.
├── docker-compose.yml          # serviços da aplicação + perfis de teste
├── backend/
│   ├── Dockerfile              # php:8.3-apache + mod_rewrite
│   ├── bin/
│   │   ├── init-db.php         # cria e atualiza as tabelas na subida do container
│   │   └── carga-demo.php      # pessoas fictícias, só em banco vazio (DEMO=0 desliga)
│   ├── database/schema.sql     # DDL do banco
│   ├── docker/
│   │   ├── apache-vhost.conf   # DocumentRoot -> public/
│   │   ├── php.ini
│   │   └── entrypoint.sh       # inicializa o banco, carrega a demonstração e sobe o Apache
│   ├── public/
│   │   ├── index.php           # front controller (único arquivo acessível)
│   │   └── .htaccess           # encaminha tudo para index.php
│   ├── tests/                  # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php         # runner: 308 casos, sem rede e sem banco em arquivo
│   │   ├── rodar.php           # suíte HTTP contra o container: 92 casos
│   │   ├── contrato.php        # 44 promessas de PessoaRepository, rodadas 2×
│   │   ├── repositorioEmMemoria.php # dublê que prova o contrato sem SQL
│   │   ├── relogioFixo.php     # relógio parado numa data, para testar idade e aniversários
│   │   ├── assertivas.php      # micro-runner (afirmar, afirmarIgual, capturar)
│   │   ├── http.php            # cliente HTTP mínimo (sem curl)
│   │   ├── apoioHttp.php       # pedido à API, CPF novo, pessoa descartável
│   │   ├── grupos/             # cpf, validação, endereço, contatos, idade, painel, serviço...
│   │   └── casos/              # HTTP: crud e protocolo (CORS, 405, JSON)
│   └── src/
│       ├── autoload.php        # autoload PSR-4 sem Composer
│       ├── Bootstrap.php       # composition root (monta as dependências)
│       ├── Routes.php          # tabela de rotas da API
│       ├── Config/             # variáveis de ambiente
│       ├── Database/           # conexão PDO e Esquema (cria tabelas e colunas que faltam)
│       ├── Domain/             # Pessoa, Cpf, Endereco, Contato, Categoria, Uf, Relogio, validador
│       ├── Repository/         # interface + implementação PDO (único lugar com SQL)
│       ├── Service/            # PessoaService (regras) e PainelService (totais)
│       ├── Controller/         # PessoaController e PainelController: HTTP <-> serviço
│       ├── Demo/               # pessoas fictícias e a carga de demonstração
│       ├── Http/               # Request, Response, Router, Cors, ErrorHandler, Presenter
│       └── Exception/          # erros com semântica HTTP (sem JSON)
├── frontend/
│   ├── Dockerfile              # httpd:2.4-alpine
│   ├── package.json            # só metadados + script de teste (sem dependências)
│   ├── tests/                  # suíte do navegador, sem npm install
│   │   ├── rodar.js            # runner: 222 casos em 11 grupos
│   │   ├── assertivas.js       # micro-runner (afirmar, afirmarIgual, capturar)
│   │   └── grupos/             # cpf, validação, api, formulário, rotas, datas, cep, contatos...
│   └── public/
│       ├── index.html          # as três telas
│       ├── css/style.css       # tema claro, azul, menu horizontal no topo
│       └── js/
│           ├── config.js       # endereço da API (mesmo host da página, porta 8081)
│           ├── rotas.js        # lê o endereço depois do # e diz qual tela mostrar
│           ├── api.js          # cliente HTTP (fetch injetável)
│           ├── cep.js          # consulta ao ViaCEP (fetch injetável) e máscara de CEP
│           ├── cpf.js          # máscara e validação de CPF
│           ├── mascara.js      # aplica uma máscara sem tirar o cursor do lugar
│           ├── datas.js        # idade e formatação de datas
│           ├── categorias.js   # cliente, fornecedor, funcionário
│           ├── contatos.js     # lista de contatos como estado puro (principal por tipo)
│           ├── painel.js       # largura das barras, nome do mês
│           ├── ufs.js          # as 27 siglas
│           ├── validador.js    # validação dos campos no navegador
│           ├── ui.js           # fachada da apresentação
│           ├── ui/
│           │   ├── navegacao.js   # mostra uma tela e esconde as outras
│           │   ├── painel.js      # cartões, barras e aniversariantes
│           │   ├── filtro.js      # botões de categoria da lista
│           │   ├── tabela.js      # listagem, carregamento e ações
│           │   ├── formulario.js  # campos, erros e eventos
│           │   ├── contatos.js    # bloco de telefones e e-mails
│           │   └── mensagens.js   # feedback ao usuário
│           └── app.js          # orquestração dos eventos
└── scripts/smoke-test.sh       # teste de fumaça do CRUD com curl
```

**Por que essa divisão?** Cada arquivo tem uma responsabilidade (SRP):

- `Domain/Pessoa` não conhece HTTP nem SQL; `PessoaValidator` devolve um `ValidationResult` (dados + erros);
- `Controller` só converte HTTP em chamadas de serviço;
- `Service` aplica regras (validação, CPF único) e depende de `PessoaRepository` e `PessoaValidatorInterface`;
  `PainelService` monta os totais pedindo as contagens ao repositório e o mês ao `Relogio`;
- `Repository` é uma interface; `PdoPessoaRepository` é a implementação SQLite.
  Trocar banco = criar outra implementação e mudar uma linha do `Bootstrap`.
- `Http/ErrorHandler` é o único lugar que transforma exceções em JSON de erro;
- `Http/PessoaPresenter` é o único lugar que define o formato de saída de uma pessoa;
- `Domain/Relogio` é a única fonte de "hoje": a idade é calculada na hora, nunca gravada, e os testes
  usam um relógio parado.

---

## 4. API

Base: `http://localhost:8081`

O mesmo contrato que o livro documenta no capítulo 3 e implementa no capítulo 10. Lá os caminhos
ganham o prefixo `/api` porque o mesmo processo também serve o site em HTML; aqui a API é o sistema
inteiro, então as rotas ficam na raiz.

| Método   | Rota                    | Descrição                               | Sucesso |
| -------- | ----------------------- | --------------------------------------- | ------- |
| `GET`    | `/health`               | Verificação de saúde                    | `200`   |
| `GET`    | `/painel`               | Totais e aniversariantes do mês         | `200`   |
| `GET`    | `/pessoas`              | Lista pessoas                           | `200`   |
| `GET`    | `/pessoas?categoria=x`  | Lista só `cliente`, `fornecedor` ou `funcionario` | `200` |
| `GET`    | `/pessoas/{id}`         | Busca uma pessoa                        | `200`   |
| `POST`   | `/pessoas`              | Cadastra pessoa                         | `201`   |
| `PUT`    | `/pessoas/{id}`         | Atualiza pessoa                         | `200`   |
| `DELETE` | `/pessoas/{id}`         | Remove pessoa                           | `204`   |

### Corpo de entrada (POST/PUT)

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva",
  "data_nascimento": "1990-05-12",
  "categorias": ["cliente", "fornecedor"],
  "endereco": {
    "cep": "01001-000",
    "logradouro": "Praça da Sé",
    "numero": "100",
    "complemento": "",
    "bairro": "Sé",
    "cidade": "São Paulo",
    "uf": "SP"
  },
  "contatos": [
    { "tipo": "telefone", "valor": "(11) 98888-7777", "principal": true },
    { "tipo": "telefone", "valor": "(11) 3888-7777", "principal": false },
    { "tipo": "email", "valor": "maria@exemplo.com", "principal": true }
  ]
}
```

CPF, CEP e telefone podem ser enviados com ou sem máscara: a API guarda só os dígitos.
`endereco` pode ser `null` e `contatos` pode ser `[]`. O `PUT` substitui a pessoa inteira,
inclusive a lista de contatos.

### Resposta de sucesso

```json
{
  "data": {
    "id": 1,
    "nome": "Maria da Silva",
    "cpf": "52998224725",
    "rg": "12.345.678-9",
    "nome_genitora": "Ana da Silva",
    "data_nascimento": "1990-05-12",
    "idade": 36,
    "endereco": {
      "cep": "01001000", "logradouro": "Praça da Sé", "numero": "100", "complemento": "",
      "bairro": "Sé", "cidade": "São Paulo", "uf": "SP"
    },
    "contatos": [
      { "tipo": "telefone", "valor": "11988887777", "principal": true },
      { "tipo": "telefone", "valor": "1138887777", "principal": false },
      { "tipo": "email", "valor": "maria@exemplo.com", "principal": true }
    ],
    "categorias": ["cliente", "fornecedor"]
  }
}
```

A `idade` é calculada a cada resposta, no fuso de São Paulo; não existe coluna de idade no banco.
A listagem inclui `meta.total`. O `POST` devolve também o cabeçalho `Location: /pessoas/{id}`.

### Painel (`GET /painel`)

```json
{
  "data": {
    "total": 30,
    "por_categoria": [
      { "categoria": "cliente", "total": 18 },
      { "categoria": "fornecedor", "total": 8 },
      { "categoria": "funcionario", "total": 8 }
    ],
    "por_estado": [{ "uf": "SP", "total": 8 }],
    "por_cidade": [{ "cidade": "São Paulo", "uf": "SP", "total": 4 }],
    "mes": 12,
    "aniversariantes": [{ "id": 12, "nome": "Leonardo Vieira Paz", "dia": 9, "idade_que_completa": 45 }]
  }
}
```

Quem tem duas categorias conta nas duas (por isso a soma passa do total). `por_estado` e
`por_cidade` vêm do maior para o menor; `por_cidade` traz as dez maiores. Quem não tem endereço
fica fora dessas duas listas.

### Resposta de erro

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "cpf": "O CPF informado é inválido.",
      "endereco.cep": "O CEP deve ter 8 dígitos.",
      "contatos.1.valor": "O telefone deve ter 10 ou 11 dígitos, com DDD.",
      "contatos": "Marque um e-mail como principal."
    }
  }
}
```

As chaves de `fields` apontam o campo: `endereco.cep` para um campo do endereço,
`contatos.1.valor` para a segunda linha de contato (a contagem começa em zero) e `contatos` para
uma regra da lista inteira. O site usa a chave para pintar o campo certo.

Os códigos são `validation_error`, `not_found`, `route_not_found`, `method_not_allowed`,
`invalid_json`, `unsupported_media_type`, `cpf_conflict` e `internal_error` — os mesmos do livro.

| Status | Quando acontece                                       |
| ------ | ----------------------------------------------------- |
| `400`  | JSON malformado                                       |
| `404`  | Rota ou pessoa inexistente                            |
| `405`  | Método não permitido na rota (responde `Allow`)       |
| `409`  | CPF recusado pela restrição `UNIQUE` (corrida)        |
| `415`  | Corpo enviado sem `Content-Type: application/json`    |
| `422`  | Validação de campos (inclusive CPF duplicado e `?categoria=` desconhecida) |
| `500`  | Erro inesperado (detalhes apenas no log do container) |

### Exemplos com curl

```bash
curl http://localhost:8081/pessoas
curl 'http://localhost:8081/pessoas?categoria=fornecedor'
curl http://localhost:8081/painel

curl -X POST http://localhost:8081/pessoas \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva","data_nascimento":"1990-05-12","categorias":["cliente"],"endereco":null,"contatos":[]}'

curl -X DELETE http://localhost:8081/pessoas/1
```

---

## 5. Regras de validação

| Campo             | Regra                                                                  |
| ----------------- | ---------------------------------------------------------------------- |
| `nome`            | Obrigatório, 3–120 caracteres, letras/espaços/apóstrofo/ponto/hífen    |
| `cpf`             | Obrigatório, 11 dígitos, dígitos verificadores válidos e **único**     |
| `rg`              | Obrigatório, 4–20 caracteres (letras, números, `.`, `/`, `-`, espaço)  |
| `nome_genitora`   | Mesmas regras do `nome`                                                |
| `data_nascimento` | Obrigatória, `AAAA-MM-DD`, data que existe, não futura, até 130 anos   |
| `categorias`      | Pelo menos uma entre `cliente`, `fornecedor` e `funcionario`           |
| `endereco`        | Opcional; quando informado, CEP com 8 dígitos, logradouro, número, bairro, cidade e UF válida são obrigatórios (complemento é livre) |
| `contatos`        | Opcionais; telefone com 10 ou 11 dígitos (com DDD), e-mail válido, sem repetidos, no máximo 5 de cada tipo e **exatamente um principal por tipo** que a pessoa tiver |

O CEP só é conferido quanto ao formato: a API não chama o ViaCEP, então nenhum teste e nenhum
cadastro depende de internet.

A validação existe **nos dois lados**, de propósito:

- no navegador (`js/validador.js`) para dar retorno rápido ao usuário;
- na API (`Domain/PessoaValidator.php`), que é a **fonte da verdade**.

Nunca confie apenas na validação do frontend: qualquer pessoa pode chamar a API diretamente.

### CORS

Como o frontend (`:8080`) e a API (`:8081`) são origens diferentes, o navegador bloqueia as chamadas
`fetch` sem autorização. A classe `Http/Cors.php` responde com:

- `Access-Control-Allow-Origin` apenas para as origens listadas em `CORS_ALLOWED_ORIGINS`
  (padrão: `http://localhost:8080` e `http://127.0.0.1:8080`);
- `Vary: Origin` em todas as respostas, inclusive quando a origem é negada;
- resposta `204` para o *preflight* `OPTIONS`.

A classe `Http/Cors.php` não chama `header()`: devolve um mapa de cabeçalhos que o
`Bootstrap` anexa à `Response` (`withHeaders`). Assim a decisão fica testável,
separada do efeito de escrita na saída.

Para permitir outra origem, altere a variável no `docker-compose.yml` e recrie o backend:

```yaml
environment:
  CORS_ALLOWED_ORIGINS: "http://localhost:8080,http://localhost:3000"
```

O CORS é uma regra **do navegador**. `curl` e Postman ignoram esse bloqueio.

---

## 6. Banco de dados

SQLite foi escolhido para manter o projeto simples: não há terceiro container, senha ou usuário,
e o arquivo fica no volume Docker `backend-data` (`/var/lib/crud-pessoas/pessoas.sqlite`).
O acesso é feito exclusivamente com **PDO e prepared statements** (proteção contra SQL injection).

Três tabelas (o DDL completo está em `backend/database/schema.sql`):

| Tabela              | Guarda                                                                       |
| ------------------- | ---------------------------------------------------------------------------- |
| `pessoas`           | dados pessoais, `data_nascimento` e o endereço (um por pessoa, nas colunas `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `uf`) |
| `pessoa_categorias` | uma linha por categoria da pessoa (`pessoa_id`, `categoria`)                  |
| `contatos`          | uma linha por telefone ou e-mail (`pessoa_id`, `tipo`, `valor`, `principal`)  |

As duas tabelas dependentes têm `ON DELETE CASCADE`, e cada gravação (pessoa + categorias +
contatos) acontece numa transação só: ou entra tudo, ou não entra nada.

`Database/Esquema` cria as tabelas e acrescenta em `pessoas` as colunas que faltarem, então um
banco criado pela versão antiga do projeto continua funcionando — os cadastros antigos aparecem
sem data, endereço e categoria até serem editados.

Quer usar MySQL/MariaDB? Basta:

1. adicionar um serviço `mysql`/`mariadb` no `docker-compose.yml`;
2. criar uma `MysqlPessoaRepository` implementando `Repository/PessoaRepository`;
3. trocar a instância no método `repositorio()` de `src/Bootstrap.php`.

Nenhuma regra de negócio precisa mudar — é o benefício de depender da interface (DIP).

---

## 7. Testando

### 7.1 Suítes automatizadas (sem PHPUnit)

```bash
docker compose --profile testes run --rm unidade           # 308 casos, sem rede e sem banco em arquivo
docker compose --profile testes run --rm testes            # 92 casos, contra o container no ar
docker compose --profile testes run --rm frontend-testes   # 222 casos do navegador, sem instalar nada
```

Ou direto na máquina, se houver `php` e `node`:

```bash
php backend/tests/unidade.php                      # unidade + contrato
APP_URL=http://localhost:8081 php backend/tests/rodar.php
cd frontend && node tests/rodar.js                 # ou: bun tests/rodar.js
```

Nenhuma suíte usa internet: a consulta de CEP é testada com um `fetch` falso.

| Grupo (unidade) | Casos | O que prova |
| --------------- | ----: | ----------- |
| `cpf` | 11 | máscara, dígitos verificadores, sequências repetidas, entradas inválidas |
| `validação` | 39 | aceita e normaliza; uma mensagem por campo, com o texto exato; data e categorias |
| `resultado` | 5 | `ValidationResult` é imutável e preserva o primeiro erro do campo |
| `rotas` | 14 | `{id:int}` só casa com número, fábricas adiam os controllers, `/painel` só aceita `GET` |
| `serviço` | 26 | CPF único, 404 antes de validar, filtro por categoria, atualizar sem trocar o próprio CPF |
| `erros` | 15 | 422/405/404/400/409/500, `fields`, `Allow`, `UNIQUE` de CPF e 23000 que não é CPF |
| `endereço` | 29 | opcional mas completo, CEP e UF, chaves `endereco.campo` |
| `contatos` | 33 | telefone e e-mail, repetidos, limite de 5, um principal por tipo, chaves `contatos.N.valor` |
| `idade` | 12 | relógio fixo: véspera e dia do aniversário, 29 de fevereiro, virada de ano |
| `painel` | 11 | banco vazio, duas categorias, empates, dez maiores cidades, aniversariantes do mês |
| `demonstração` | 11 | as 30 pessoas fictícias passam pela validação; banco com dados não recebe carga |
| `esquema` | 5 | banco antigo ganha as colunas novas sem perder dados; aplicar duas vezes não quebra |
| `repositório PDO` | 9 | transação: falha no meio não deixa pessoa pela metade; `CASCADE` ao excluir |
| `contrato` | 44 × 2 | as **mesmas** promessas passam no `PdoPessoaRepository` e no dublê em memória |

A suíte HTTP (`rodar.php`) tem 20 testes: além do protocolo (health, 201 + `Location`, 422 por
campo, CPF repetido, 404, 405 com `Allow`, JSON quebrado, 415, CORS, `nosniff`), cobre o formato
novo — data e idade, endereço, contatos, filtro por categoria e `/painel`. Cada teste cria a
própria pessoa com um CPF válido e inédito e apaga no fim, e o painel é comparado **antes e
depois** do cadastro, então a suíte roda num banco com dados (inclusive os de demonstração).

O contrato é o motivo de existir o dublê: as duas implementações passam pelos mesmos 44 casos —
CRUD, filtro, categorias, endereço, contatos e todas as contagens do painel —, o que transforma
"respeita a interface" em algo verificado, e não apenas afirmado.

A suíte do frontend importa os módulos ES reais no Node, sem DOM e sem rede: `fetch` é injetado
e a máscara recebe um objeto com `value`/`selectionStart`.

| Grupo (site) | Casos | O que prova |
| ------------ | ----: | ----------- |
| `cpf` | 14 | máscara e dígitos verificadores |
| `validação` | 52 | os mesmos campos e mensagens da API, com as mesmas chaves |
| `api` | 21 | erro da API, 2xx sem JSON, 204, queda de rede, filtro e painel |
| `formulário` | 9 | máscara preservando o cursor |
| `rotas` | 15 | o endereço depois do `#` vira tela; endereço desconhecido cai no painel |
| `config` | 4 | a API é procurada no mesmo host da página |
| `datas` | 16 | idade e formatação de datas |
| `categorias` | 4 | rótulos |
| `cep` | 42 | máscara, CEP encontrado, não encontrado, serviço fora do ar, demora, resposta atrasada descartada |
| `contatos` | 30 | adicionar, remover, trocar o principal, limite, o que vai para a API |
| `painel` | 15 | largura das barras (inclusive sem dados), nome do mês, texto do aniversário |

A orquestração de `app.js` e o DOM não são exercitados automaticamente — ficam no checklist manual abaixo.

### 7.2 Teste de fumaça

Com a stack no ar:

```bash
./scripts/smoke-test.sh
```

O script verifica: health check, frontend, preflight CORS, cadastro com endereço, categorias e
contatos, CPF duplicado, CPF inválido, listagem, busca (com idade e contatos normalizados), filtro
por categoria (e `422` para categoria desconhecida), painel, atualização, `404` ao
atualizar/excluir id inexistente, `405` com `Allow`, exclusão, `404` após exclusão e rota
inexistente. A pessoa criada é apagada no fim.

### 7.3 Checklist manual

1. abrir o site → o painel mostra os totais, as barras por estado e cidade e os aniversariantes do mês;
2. clicar no cartão "fornecedores" → a lista abre já filtrada; "Todas" volta a mostrar todo mundo;
3. "+ Nova pessoa", digitar o CEP `01001-000` → rua, bairro, cidade e estado são preenchidos;
4. digitar o CEP `99999-999` → aviso de CEP não encontrado e os campos continuam editáveis;
5. informar a data de nascimento → a idade aparece ao lado, antes de salvar;
6. adicionar dois telefones e um e-mail, trocar o telefone principal, remover o principal → o outro assume;
7. salvar sem categoria ou com telefone curto → o erro aparece no campo certo;
8. cadastrar uma pessoa válida → volta para a lista com a mensagem de sucesso e a pessoa aparece;
9. tentar CPF repetido → mensagem no campo CPF;
10. editar → o formulário abre preenchido (endereço e contatos inclusive) e salva com `PUT`;
11. excluir → confirmação e remoção da tabela;
12. recarregar a página → dados continuam lá (persistidos no volume) e a tela continua a mesma;
13. clicar duas vezes em "Cadastrar" → botão desabilita e só um `POST` sai na aba Network;
14. corrigir um dígito no meio do CPF → o cursor fica onde estava, não pula para o fim.

---

## 8. Decisões didáticas

- **Autoload próprio** em vez de Composer: mostra o que o `spl_autoload_register` faz.
- **`public/index.php` como único ponto de entrada**: `src/` e `database/` não são acessíveis pela web
  (teste: `http://localhost:8081/src/Domain/Pessoa.php` devolve `404`).
- **ES Modules nativos** (`<script type="module">`): separação de arquivos sem bundler.
- **`textContent` em vez de `innerHTML`** ao montar a tabela: evita XSS.
- **Camadas explícitas** (Controller → Service → Repository): cada uma pode ser lida isoladamente.
- **Erros padronizados em JSON** com erros por campo, permitindo que o frontend destaque o input certo.
- **Sem container de injeção**: o `Bootstrap` monta o grafo de dependências à mão
  (~15 linhas) — mais fácil de ler do que uma biblioteca de DI em um projeto deste tamanho.
- **Rota com tipo** (`/pessoas/{id:int}`): `GET /pessoas/abc` responde `404` no roteador, sem abrir
  conexão nem consultar o banco. Tipo desconhecido (`{id:uuid}`) falha na inicialização, não em produção.
- **`Content-Type` sem caixa**: `Request::exigirJson()` usa `stripos`, então `Application/JSON`
  com `charset` funciona como o RFC 9110 manda (o valor do cabeçalho é *case-insensitive*).
- **CPF duplicado convive com os outros erros**: se o `cpf` é válido mas já existe, o `422` traz
  `fields.cpf` junto com os demais campos inválidos — o usuário corrige tudo de uma vez.
- **`23000` interpretado com cuidado**: `ErrorHandler` só culpa o CPF quando a mensagem do driver
  cita `cpf` **e** `unique`/`duplicate`; qualquer outra violação de integridade vira
  `409 integrity_conflict`, então um `NOT NULL` nunca aparece como "CPF já cadastrado".
- **Exceções de domínio sem HTTP**: `NotFoundException`/`ValidationException` estendem
  `RuntimeException`; só `HttpException` carrega status. O `ErrorHandler` é o único tradutor.
- **PDO preguiçoso**: `Bootstrap` passa uma fábrica de controller para o `Router`, então `/health`
  e rotas inexistentes respondem sem tocar no banco (rota errada não derruba a API se o banco cair).
- **Relógio injetado**: `Relogio` entra pelo `Bootstrap`; idade e aniversariantes são testados com
  uma data parada, inclusive 29 de fevereiro.
- **CEP consultado pelo navegador**: a API só confere o formato. O backend não depende de um
  serviço externo, e a consulta (`cep.js`) recebe o `fetch` por parâmetro para ser testada sem rede.
- **Painel calculado no banco**: as contagens são consultas do repositório (`GROUP BY`), não um
  laço no serviço — e fazem parte do contrato, então o dublê em memória prova as mesmas respostas.
- **Uma transação por gravação**: pessoa, categorias e contatos entram juntos ou não entram.
- **Navegação por `#`**: três telas num `index.html` só, sem servidor de rotas e sem framework.
- **Dados de demonstração pelo serviço**: a carga usa `PessoaService::criar`, então um dado fictício
  inválido falha no teste, não na frente do usuário.
- **No navegador**: trava de envio (clique duplo dispara um `POST` só), `2xx` sem JSON vira
  `ApiError` em vez de `null`, e a máscara de CPF preserva o cursor ao editar no meio do número.

### Aderência ao SOLID

| Princípio | Onde aparece                                              |
| --------- | --------------------------------------------------------- |
| **SRP**   | `Controller` (HTTP ↔ serviço), `Service` (regras), `Repository` (SQL), `Http/ErrorHandler` (exceções → JSON), `Http/PessoaPresenter` (entidade → contrato), `Routes` (tabela de rotas); no frontend, `ui/formulario.js`, `ui/tabela.js` e `ui/mensagens.js` |
| **OCP**   | `Router::map()` aceita qualquer verbo (novo verbo não exige editar o roteador); hierarquia de `Exception` extensível; `PessoaRepository` aceita novas implementações |
| **LSP**   | `PessoaRepository` tem duas implementações — `PdoPessoaRepository` e o dublê `PessoaRepositoryEmMemoria` — que passam no mesmo `tests/contrato.php` (44 casos cada, do CRUD às contagens do painel); `MethodNotAllowedException` só acrescenta dados ao contrato de `HttpException` |
| **ISP**   | `PessoaValidatorInterface` expõe só `validar()`; `PessoaRepository` expõe só as operações usadas pelo serviço — o dublê de teste implementa a interface inteira, sem stub vazio |
| **DIP**   | `Service` depende de `PessoaValidatorInterface` + `PessoaRepository`; `Cors` apenas **devolve** cabeçalhos (quem escreve é o `ResponseEmitter`); no frontend, `criarPessoasApi({ baseUrl, fetchImpl })` permite injetar o `fetch` |

O `Bootstrap` é o **composition root**: único lugar que instancia implementações concretas.
`Config` é um adaptador de variáveis de ambiente usado apenas por ele e pelos scripts
de `bin/` — por isso é estático e não recebe interface.

Uma divergência conhecida em relação ao livro: o `ErrorHandler` monta o payload por `instanceof`
(`ValidationException` acrescenta `fields`, `MethodNotAllowedException` acrescenta `Allow`), então
um **novo** formato de erro exige editar o handler. No livro (cap. 10), `ErroHttp` já carrega
`campos` na classe base e `traduzir()` pergunta uma única vez. O comportamento atual está fixado
em `backend/tests/grupos/erros.php` — se o handler mudar, o teste avisa.

---

## 9. Limitações (importante)

- Projeto **didático**: não há autenticação, autorização, HTTPS, rate limit, paginação nem busca por nome.
- Um endereço por pessoa. O preenchimento pelo CEP depende do ViaCEP estar no ar; sem ele, o
  endereço é digitado à mão.
- CPF/RG são dados pessoais; use apenas dados fictícios (LGPD).
- `display_errors` está desligado no container; detalhes vão para `docker compose logs backend`.
- Não use em produção sem adicionar autenticação, HTTPS, backups e *hardening* do Apache/PHP.

---

## 10. Solução de problemas

| Sintoma                                 | Causa provável / solução                                     |
| --------------------------------------- | ------------------------------------------------------------ |
| `Não foi possível conectar ao servidor` | backend parado ou porta 8081 ocupada (`docker compose ps`)   |
| Erro de CORS no console                 | origem fora de `CORS_ALLOWED_ORIGINS`                        |
| Porta 8080/8081 em uso                  | altere o mapeamento no `docker-compose.yml` e `js/config.js` |
| Alterações não aparecem                 | rebuild: `docker compose up --build`                         |
| Quero voltar aos dados de demonstração  | `docker compose down -v && docker compose up --build`        |
| Quero começar com banco vazio           | `docker compose down -v` e depois `DEMO=0 docker compose up --build` |
| O CEP não preenche o endereço           | sem internet ou ViaCEP fora do ar: preencha à mão            |
