<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Validação de campos independente de HTTP e de banco de dados.
 * Devolve os dados normalizados e os erros por campo dentro de um
 * ValidationResult, sem arrays soltos.
 */
final class PessoaValidator implements PessoaValidatorInterface
{
    private const NOME_MINIMO = 3;
    private const NOME_MAXIMO = 120;
    private const RG_MINIMO = 4;
    private const RG_MAXIMO = 20;
    private const IDADE_MAXIMA = 130;

    public const MENSAGEM_CATEGORIA_INVALIDA = 'Categoria inválida. Use cliente, fornecedor ou funcionario.';

    public function __construct(private readonly Relogio $relogio = new RelogioDoSistema())
    {
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [
            'nome' => $this->normalizarEspacos($this->texto($dados, 'nome')),
            'cpf' => preg_replace('/\D+/', '', $this->texto($dados, 'cpf')) ?? '',
            'rg' => $this->texto($dados, 'rg'),
            'nome_genitora' => $this->normalizarEspacos($this->texto($dados, 'nome_genitora')),
            'data_nascimento' => $this->texto($dados, 'data_nascimento'),
        ];

        $erroDeCategorias = $this->validarCategorias($dados['categorias'] ?? null);
        $normalizados['categorias'] = $erroDeCategorias === null ? Categoria::normalizar($dados['categorias']) : [];

        [$normalizados['endereco'], $errosDeEndereco] = $this->validarEndereco($dados['endereco'] ?? null);

        $erros = array_filter(
            [
                'nome' => $this->validarNome($normalizados['nome'], 'nome'),
                'cpf' => $this->validarCpf(new Cpf($normalizados['cpf'])),
                'rg' => $this->validarRg($normalizados['rg']),
                'nome_genitora' => $this->validarNome($normalizados['nome_genitora'], 'nome da genitora'),
                'data_nascimento' => $this->validarNascimento($normalizados['data_nascimento']),
                'categorias' => $erroDeCategorias,
            ],
            static fn (?string $erro): bool => $erro !== null,
        ) + $errosDeEndereco;

        return new ValidationResult($normalizados, $erros);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    private function normalizarEspacos(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    private function validarNome(string $nome, string $rotulo): ?string
    {
        if ($nome === '') {
            return sprintf('O %s é obrigatório.', $rotulo);
        }

        if (mb_strlen($nome) < self::NOME_MINIMO) {
            return sprintf('O %s deve ter no mínimo %d caracteres.', $rotulo, self::NOME_MINIMO);
        }

        if (mb_strlen($nome) > self::NOME_MAXIMO) {
            return sprintf('O %s deve ter no máximo %d caracteres.', $rotulo, self::NOME_MAXIMO);
        }

        if (preg_match("/^[\p{L}][\p{L} '.-]*$/u", $nome) !== 1) {
            return sprintf('O %s contém caracteres inválidos.', $rotulo);
        }

        return null;
    }

    private function validarCpf(Cpf $cpf): ?string
    {
        if ($cpf->digitos() === '') {
            return 'O CPF é obrigatório.';
        }

        if (strlen($cpf->digitos()) !== 11) {
            return 'O CPF deve conter 11 dígitos.';
        }

        if (!$cpf->valido()) {
            return 'O CPF informado é inválido.';
        }

        return null;
    }

    private function validarRg(string $rg): ?string
    {
        if ($rg === '') {
            return 'O RG é obrigatório.';
        }

        if (mb_strlen($rg) < self::RG_MINIMO || mb_strlen($rg) > self::RG_MAXIMO) {
            return sprintf('O RG deve ter entre %d e %d caracteres.', self::RG_MINIMO, self::RG_MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9./\- ]+$#', $rg) !== 1) {
            return 'O RG contém caracteres inválidos.';
        }

        return null;
    }

    private function validarNascimento(string $data): ?string
    {
        if ($data === '') {
            return 'A data de nascimento é obrigatória.';
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $partes) !== 1) {
            return 'A data de nascimento deve estar no formato AAAA-MM-DD.';
        }

        if (!checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            return 'A data de nascimento não existe no calendário.';
        }

        $nascimento = new DateTimeImmutable($data . ' 00:00:00');
        $hoje = $this->relogio->hoje();

        if ($nascimento > $hoje) {
            return 'A data de nascimento não pode estar no futuro.';
        }

        if ($nascimento < $hoje->modify(sprintf('-%d years', self::IDADE_MAXIMA))) {
            return sprintf('A data de nascimento não pode ser de mais de %d anos atrás.', self::IDADE_MAXIMA);
        }

        return null;
    }

    /** Campos de texto do endereço: rótulo com artigo, obrigatoriedade e tamanho máximo. */
    private const CAMPOS_DO_ENDERECO = [
        'logradouro' => ['O logradouro', 'obrigatório', 120],
        'numero' => ['O número', 'obrigatório', 10],
        'complemento' => ['O complemento', null, 60],
        'bairro' => ['O bairro', 'obrigatório', 80],
        'cidade' => ['A cidade', 'obrigatória', 80],
    ];

    /**
     * Endereço é opcional, mas completo quando informado.
     *
     * @return array{0: array<string, string>|null, 1: array<string, string>} endereço normalizado (ou null) e erros
     */
    private function validarEndereco(mixed $endereco): array
    {
        if ($endereco === null || $endereco === []) {
            return [null, []];
        }

        if (!is_array($endereco) || array_is_list($endereco)) {
            return [null, ['endereco' => 'Endereço inválido.']];
        }

        $normalizado = ['cep' => preg_replace('/\D+/', '', $this->texto($endereco, 'cep')) ?? ''];

        foreach (array_keys(self::CAMPOS_DO_ENDERECO) as $campo) {
            $normalizado[$campo] = $this->normalizarEspacos($this->texto($endereco, $campo));
        }

        $normalizado['uf'] = mb_strtoupper($this->texto($endereco, 'uf'));

        if (implode('', $normalizado) === '') {
            return [null, []];
        }

        $erros = ['endereco.cep' => match (true) {
            $normalizado['cep'] === '' => 'O CEP é obrigatório.',
            strlen($normalizado['cep']) !== 8 => 'O CEP deve conter 8 dígitos.',
            default => null,
        }];

        foreach (self::CAMPOS_DO_ENDERECO as $campo => [$rotulo, $obrigatorio, $maximo]) {
            $erros['endereco.' . $campo] = match (true) {
                $normalizado[$campo] === '' && $obrigatorio !== null => sprintf('%s é %s.', $rotulo, $obrigatorio),
                mb_strlen($normalizado[$campo]) > $maximo => sprintf('%s deve ter no máximo %d caracteres.', $rotulo, $maximo),
                default => null,
            };
        }

        $erros['endereco.uf'] = match (true) {
            $normalizado['uf'] === '' => 'O estado é obrigatório.',
            !Uf::existe($normalizado['uf']) => 'Estado inválido. Use a sigla com duas letras, como SP.',
            default => null,
        };

        // Mesma ordem das chaves em toda resposta, igual à de Endereco::paraArray().
        $ordenado = [
            'cep' => $normalizado['cep'],
            'logradouro' => $normalizado['logradouro'],
            'numero' => $normalizado['numero'],
            'complemento' => $normalizado['complemento'],
            'bairro' => $normalizado['bairro'],
            'cidade' => $normalizado['cidade'],
            'uf' => $normalizado['uf'],
        ];

        return [$ordenado, array_filter($erros, static fn (?string $erro): bool => $erro !== null)];
    }

    private function validarCategorias(mixed $categorias): ?string
    {
        if (!is_array($categorias) || $categorias === [] || !array_is_list($categorias)) {
            return 'Escolha pelo menos uma categoria.';
        }

        foreach ($categorias as $categoria) {
            if (!Categoria::existe($categoria)) {
                return self::MENSAGEM_CATEGORIA_INVALIDA;
            }
        }

        return null;
    }
}
