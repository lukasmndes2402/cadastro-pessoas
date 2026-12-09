# Brief de partida — melhorar o CRUD de pessoas do livro

Esta pasta é o **projeto original que o professor deu**: o CRUD de cadastro de pessoas do livro
*Programação Web, Padrões e SOLID* (pasta `livro/`), sem nenhuma melhoria ainda. O trabalho é o
mesmo do colega: **pegar este CRUD e melhorá-lo**. A diferença é que as melhorias são as suas.

## Como rodar o original

```bash
docker compose up --build        # site em http://127.0.0.1:8080, API em http://127.0.0.1:8081
docker compose --profile testes run --rm unidade          # testes de unidade + contrato
docker compose --profile testes run --rm testes           # testes HTTP (com a stack no ar)
docker compose --profile testes run --rm frontend-testes  # testes do front
```

Use `127.0.0.1`, não `localhost` (no Windows o `localhost` pode travar). O `README.md` explica a
API, as camadas e as decisões do original.

## Como o código está organizado

`Router → Controller → Service → Repository → PDO (SQLite)`, sem framework. O `Bootstrap` monta
tudo; o SQL só existe no `Repository`; o `Service` não conhece HTTP. No site, ES Modules puros e
DOM montado com `textContent` (nunca `innerHTML`). Os testes usam um mini-runner próprio, sem
PHPUnit. Vale manter essas regras: o professor avalia a arquitetura do livro.

## O que o projeto do colega já fez (não repita)

O colega transformou este mesmo CRUD num **sistema de recepção de clínica**: pacientes, médicos,
consultas com agenda, painel com cards e gráfico por especialidade, tema escuro roxo, login da
recepção, MySQL no Docker e busca sem acento. Os dois trabalhos vão para o mesmo professor: o seu
tem que seguir **outro caminho de melhoria**, com outras telas, outro painel e outro visual.

## Ideias de melhoria que continuam sendo "cadastro de pessoas"

Escolha o seu caminho (ou misture). Exemplos:

- **Endereço e contatos:** CEP com preenchimento automático, vários telefones e e-mails por pessoa.
- **Lista profissional:** paginação, ordenação por coluna, filtros e busca.
- **Histórico de alterações:** quem mudou o quê e quando; "lixeira" para restaurar excluídos.
- **Importar e exportar:** CSV de entrada e de saída, relatório para imprimir.
- **Painel próprio:** números que façam sentido para o seu tema (cadastros por mês, por cidade, por faixa de idade…).
- **Visual próprio:** tema claro ou outra paleta, outro layout (por exemplo, menu no topo, cards em vez de tabela).
- **Qualidade:** mais validações, mais testes, banco diferente (MySQL, MariaDB ou Postgres, que estão no quadro do professor).

## Prompt para colar

> Vou trabalhar no projeto em `C:\Users\Wanderson\Documents\crud-pessoas-parceiro`. É o CRUD de cadastro de pessoas do livro *Programação Web, Padrões e SOLID* (PHP 8.3 + JS sem framework, Docker, SQLite), e o meu trabalho de faculdade é melhorá-lo. Um colega já fez outra versão (um sistema de clínica com médicos, agenda, painel escuro roxo e login), então **o meu precisa seguir outro caminho**, com outras telas, outro painel e outro visual. Leia primeiro `docs/brief-parceiro.md` e o `README.md`. Minha ideia é: **[descreva aqui]**. Comece me ajudando a definir as melhorias (brainstorming), depois escreva um spec e um plano em etapas. Mantenha as camadas do livro, escreva os testes antes do código, mantenha as suítes verdes e me mostre cada plano antes de implementar. Fale comigo em português.
