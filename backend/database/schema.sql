-- Esquema do banco de dados (SQLite).
-- Aplicado por Database/Esquema.php (chamado pelo bin/init-db.php) na subida
-- do container; é idempotente. Colunas acrescentadas depois da primeira versão
-- também precisam entrar na lista de Esquema.php, para bancos já existentes.

CREATE TABLE IF NOT EXISTS pessoas (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nome           TEXT NOT NULL,
    cpf            TEXT NOT NULL UNIQUE,
    rg             TEXT NOT NULL,
    nome_genitora  TEXT NOT NULL,
    data_nascimento TEXT,
    cep            TEXT,
    logradouro     TEXT,
    numero         TEXT,
    complemento    TEXT,
    bairro         TEXT,
    cidade         TEXT,
    uf             TEXT,
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_pessoas_nome ON pessoas (nome);

-- Categorias de cada pessoa (uma linha por categoria). Os valores válidos
-- também estão em src/Domain/Categoria.php.
CREATE TABLE IF NOT EXISTS pessoa_categorias (
    pessoa_id  INTEGER NOT NULL REFERENCES pessoas(id) ON DELETE CASCADE,
    categoria  TEXT NOT NULL CHECK (categoria IN ('cliente', 'fornecedor', 'funcionario')),
    PRIMARY KEY (pessoa_id, categoria)
);

CREATE INDEX IF NOT EXISTS idx_pessoa_categorias_categoria ON pessoa_categorias (categoria);

-- Telefones e e-mails de cada pessoa. `principal` vale 1 para um contato de
-- cada tipo; a regra é garantida pela validação (Domain/PessoaValidator.php).
CREATE TABLE IF NOT EXISTS contatos (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    pessoa_id  INTEGER NOT NULL REFERENCES pessoas(id) ON DELETE CASCADE,
    tipo       TEXT NOT NULL CHECK (tipo IN ('telefone', 'email')),
    valor      TEXT NOT NULL,
    principal  INTEGER NOT NULL DEFAULT 0 CHECK (principal IN (0, 1))
);

CREATE INDEX IF NOT EXISTS idx_contatos_pessoa ON contatos (pessoa_id);
