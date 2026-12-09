<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Categoria;
use App\Domain\Contato;
use App\Domain\Cpf;
use App\Domain\Endereco;
use App\Domain\Pessoa;
use PDO;
use Throwable;

/**
 * Único lugar do sistema que escreve SQL.
 *
 * Uma pessoa ocupa mais de uma tabela (categorias em pessoa_categorias,
 * telefones e e-mails em contatos), então criar e atualizar rodam numa transação:
 * ou grava tudo, ou não grava nada.
 */
final class PdoPessoaRepository implements PessoaRepository
{
    private const COLUNAS_DO_ENDERECO = ['cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf'];

    private const COLUMNS = 'id, nome, cpf, rg, nome_genitora, data_nascimento, cep, logradouro, numero, complemento, bairro, cidade, uf';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(?string $categoria = null): array
    {
        $filtro = '';
        $parametros = [];

        if ($categoria !== null) {
            $filtro = 'WHERE EXISTS (
                SELECT 1 FROM pessoa_categorias c
                 WHERE c.pessoa_id = pessoas.id AND c.categoria = :categoria
            )';
            $parametros['categoria'] = $categoria;
        }

        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM pessoas ' . $filtro . ' ORDER BY nome COLLATE NOCASE, id',
        );
        $statement->execute($parametros);

        return $this->hydrateAll($statement->fetchAll());
    }

    public function buscar(int $id): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    public function buscarPorCpf(string $cpf): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas WHERE cpf = :cpf');
        $statement->execute(['cpf' => $cpf]);

        return $this->hydrateAll($statement->fetchAll())[0] ?? null;
    }

    public function criar(Pessoa $pessoa): Pessoa
    {
        return $this->emTransacao(function () use ($pessoa): Pessoa {
            $statement = $this->pdo->prepare(
                'INSERT INTO pessoas
                    (nome, cpf, rg, nome_genitora, data_nascimento, cep, logradouro, numero, complemento, bairro, cidade, uf)
                 VALUES
                    (:nome, :cpf, :rg, :nome_genitora, :data_nascimento, :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :uf)',
            );
            $statement->execute($this->toParameters($pessoa));

            $gravada = $pessoa->comId((int) $this->pdo->lastInsertId());
            $this->gravarDependentes($gravada);

            return $gravada;
        });
    }

    public function atualizar(Pessoa $pessoa): bool
    {
        return $this->emTransacao(function () use ($pessoa): bool {
            $statement = $this->pdo->prepare(
                'UPDATE pessoas
                    SET nome = :nome,
                        cpf = :cpf,
                        rg = :rg,
                        nome_genitora = :nome_genitora,
                        data_nascimento = :data_nascimento,
                        cep = :cep,
                        logradouro = :logradouro,
                        numero = :numero,
                        complemento = :complemento,
                        bairro = :bairro,
                        cidade = :cidade,
                        uf = :uf,
                        atualizado_em = strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')
                  WHERE id = :id',
            );
            $statement->execute($this->toParameters($pessoa) + ['id' => $pessoa->id()]);

            if ($statement->rowCount() === 0) {
                return false;
            }

            $this->apagarDependentes((int) $pessoa->id());
            $this->gravarDependentes($pessoa);

            return true;
        });
    }

    public function remover(int $id): bool
    {
        // As tabelas dependentes têm ON DELETE CASCADE: somem junto.
        $statement = $this->pdo->prepare('DELETE FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function total(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM pessoas')->fetchColumn();
    }

    public function totalPorCategoria(): array
    {
        $contados = $this->pdo
            ->query('SELECT categoria, COUNT(*) AS total FROM pessoa_categorias GROUP BY categoria')
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        $totais = [];

        foreach (Categoria::valores() as $categoria) {
            $totais[$categoria] = (int) ($contados[$categoria] ?? 0);
        }

        return $totais;
    }

    public function totalPorEstado(): array
    {
        $statement = $this->pdo->query(
            'SELECT uf, COUNT(*) AS total FROM pessoas WHERE cep IS NOT NULL
              GROUP BY uf ORDER BY total DESC, uf',
        );

        return array_map(
            static fn (array $row): array => ['uf' => (string) $row['uf'], 'total' => (int) $row['total']],
            $statement->fetchAll(),
        );
    }

    public function totalPorCidade(int $limite): array
    {
        $statement = $this->pdo->prepare(
            'SELECT cidade, uf, COUNT(*) AS total FROM pessoas WHERE cep IS NOT NULL
              GROUP BY cidade, uf ORDER BY total DESC, cidade, uf LIMIT :limite',
        );
        $statement->bindValue('limite', $limite, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            static fn (array $row): array => [
                'cidade' => (string) $row['cidade'],
                'uf' => (string) $row['uf'],
                'total' => (int) $row['total'],
            ],
            $statement->fetchAll(),
        );
    }

    public function aniversariantesDoMes(int $mes): array
    {
        // data_nascimento é AAAA-MM-DD: o mês são os caracteres 6-7, o dia 9-10.
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM pessoas
              WHERE substr(data_nascimento, 6, 2) = :mes
              ORDER BY substr(data_nascimento, 9, 2), nome COLLATE NOCASE, id',
        );
        $statement->execute(['mes' => sprintf('%02d', $mes)]);

        return $this->hydrateAll($statement->fetchAll());
    }

    /**
     * @template T
     * @param callable(): T $operacao
     * @return T
     */
    private function emTransacao(callable $operacao): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $resultado = $operacao();
            $this->pdo->commit();

            return $resultado;
        } catch (Throwable $erro) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $erro;
        }
    }

    /** Grava o que mora fora da tabela pessoas. Espera a pessoa já com id. */
    private function gravarDependentes(Pessoa $pessoa): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pessoa_categorias (pessoa_id, categoria) VALUES (:pessoa_id, :categoria)',
        );

        foreach ($pessoa->categorias() as $categoria) {
            $statement->execute(['pessoa_id' => $pessoa->id(), 'categoria' => $categoria]);
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO contatos (pessoa_id, tipo, valor, principal) VALUES (:pessoa_id, :tipo, :valor, :principal)',
        );

        foreach ($pessoa->contatos() as $contato) {
            $statement->execute([
                'pessoa_id' => $pessoa->id(),
                'tipo' => $contato->tipo(),
                'valor' => $contato->valor(),
                'principal' => $contato->principal() ? 1 : 0,
            ]);
        }
    }

    private function apagarDependentes(int $pessoaId): void
    {
        foreach (['pessoa_categorias', 'contatos'] as $tabela) {
            $statement = $this->pdo->prepare("DELETE FROM $tabela WHERE pessoa_id = :pessoa_id");
            $statement->execute(['pessoa_id' => $pessoaId]);
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function toParameters(Pessoa $pessoa): array
    {
        return [
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
            'data_nascimento' => $pessoa->dataNascimento(),
        ] + ($pessoa->endereco()?->paraArray() ?? array_fill_keys(self::COLUNAS_DO_ENDERECO, null));
    }

    /**
     * Sem CEP gravado não há endereço: as sete colunas andam juntas.
     *
     * @param array<string, mixed> $row
     */
    private function enderecoDe(array $row): ?Endereco
    {
        if ($row['cep'] === null) {
            return null;
        }

        return Endereco::deArray(array_map(
            static fn (mixed $valor): string => (string) $valor,
            array_intersect_key($row, array_flip(self::COLUNAS_DO_ENDERECO)),
        ));
    }

    /**
     * Monta as entidades de uma vez: uma consulta por tabela dependente para
     * a lista inteira, em vez de uma por pessoa.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<Pessoa>
     */
    private function hydrateAll(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $categorias = $this->categoriasDe($ids);
        $contatos = $this->contatosDe($ids);

        return array_map(
            fn (array $row): Pessoa => new Pessoa(
                (int) $row['id'],
                (string) $row['nome'],
                new Cpf((string) $row['cpf']),
                (string) $row['rg'],
                (string) $row['nome_genitora'],
                $row['data_nascimento'] === null ? null : (string) $row['data_nascimento'],
                $categorias[(int) $row['id']] ?? [],
                $this->enderecoDe($row),
                $contatos[(int) $row['id']] ?? [],
            ),
            $rows,
        );
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<string>> categorias agrupadas por id da pessoa
     */
    private function categoriasDe(array $ids): array
    {
        $agrupadas = [];

        foreach ($this->dependentesDe('pessoa_categorias', 'pessoa_id, categoria', $ids) as $row) {
            $agrupadas[(int) $row['pessoa_id']][] = (string) $row['categoria'];
        }

        return $agrupadas;
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<Contato>> contatos agrupados por id da pessoa, na ordem em que foram gravados
     */
    private function contatosDe(array $ids): array
    {
        $agrupados = [];

        foreach ($this->dependentesDe('contatos', 'pessoa_id, tipo, valor, principal', $ids, 'ORDER BY id') as $row) {
            $agrupados[(int) $row['pessoa_id']][] = new Contato(
                (string) $row['tipo'],
                (string) $row['valor'],
                (int) $row['principal'] === 1,
            );
        }

        return $agrupados;
    }

    /**
     * Linhas de uma tabela dependente para um conjunto de pessoas. Em blocos,
     * porque o SQLite limita a quantidade de parâmetros por consulta.
     *
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    private function dependentesDe(string $tabela, string $colunas, array $ids, string $ordem = ''): array
    {
        $linhas = [];

        foreach (array_chunk($ids, 500) as $bloco) {
            $marcadores = implode(', ', array_fill(0, count($bloco), '?'));
            $statement = $this->pdo->prepare(
                "SELECT $colunas FROM $tabela WHERE pessoa_id IN ($marcadores) $ordem",
            );
            $statement->execute($bloco);
            array_push($linhas, ...$statement->fetchAll());
        }

        return $linhas;
    }
}
