<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * Pessoas fictícias para o sistema não subir vazio. Nenhuma existe: os nomes
 * são inventados, os e-mails são de @exemplo.com, os telefones não pertencem
 * a ninguém e os CPFs são bases inventadas com os dígitos verificadores
 * calculados aqui.
 *
 * Os dados cobrem os casos que as telas mostram: as três categorias (algumas
 * pessoas com duas), aniversários em todos os meses, vários estados, gente
 * sem endereço e sem contato.
 */
final class PessoasDeDemonstracao
{
    /**
     * nome, base do CPF, RG, genitora, nascimento, categorias,
     * endereço [cep, logradouro, número, complemento, bairro, cidade, uf] ou null,
     * telefones (o primeiro é o principal), e-mails (idem).
     */
    private const LINHAS = [
        ['Alice Monteiro Prado', '104582371', '32.184.556-1', 'Helena Monteiro', '1988-01-14', ['cliente'], ['01310-100', 'Avenida Paulista', '1200', 'Conjunto 81', 'Bela Vista', 'São Paulo', 'SP'], ['11987650101', '1133450101'], ['alice.prado@exemplo.com']],
        ['Bruno Tavares Leal', '217349586', '41.275.903-4', 'Sônia Tavares', '1979-02-03', ['fornecedor'], ['04538-132', 'Avenida Brigadeiro Faria Lima', '3477', '', 'Itaim Bibi', 'São Paulo', 'SP'], ['11976540202'], ['bruno.leal@exemplo.com', 'compras.leal@exemplo.com']],
        ['Camila Rocha Antunes', '328460197', 'MG-14.552.870', 'Lúcia Rocha', '1995-03-22', ['funcionario'], ['30130-010', 'Avenida Afonso Pena', '867', 'Sala 12', 'Centro', 'Belo Horizonte', 'MG'], ['31991230303'], ['camila.antunes@exemplo.com']],
        ['Diego Farias Campos', '439571208', '28.640.117-9', 'Marta Farias', '1990-04-09', ['cliente', 'fornecedor'], ['20040-020', 'Avenida Rio Branco', '156', '', 'Centro', 'Rio de Janeiro', 'RJ'], ['21988770404'], ['diego.campos@exemplo.com']],
        ['Eduarda Lima Bastos', '541682319', '09.318.442-0', 'Regina Lima', '2001-05-30', ['cliente'], ['40020-000', 'Rua Chile', '21', '', 'Centro', 'Salvador', 'BA'], ['71996650505'], ['eduarda.bastos@exemplo.com']],
        ['Felipe Nogueira Dias', '652793421', '7.845.126', 'Cecília Nogueira', '1984-06-17', ['funcionario'], ['50030-230', 'Rua do Bom Jesus', '147', '', 'Recife', 'Recife', 'PE'], ['81995540606'], ['felipe.dias@exemplo.com']],
        ['Gabriela Souto Maia', '763804532', '50.771.239-6', 'Teresa Souto', '1992-07-05', ['cliente'], ['13010-041', 'Rua Barão de Jaguara', '1010', 'Apto 34', 'Centro', 'Campinas', 'SP'], ['19984430707'], ['gabriela.maia@exemplo.com']],
        ['Heitor Azevedo Pinto', '874915643', '1.094.387.215', 'Vera Azevedo', '1975-08-26', ['fornecedor'], ['90010-150', 'Rua dos Andradas', '1234', '', 'Centro Histórico', 'Porto Alegre', 'RS'], ['51983320808', '5132250808'], ['heitor.pinto@exemplo.com']],
        ['Isabela Corrêa Lins', '985026754', '12.905.668-2', 'Paula Corrêa', '1998-09-11', ['cliente'], ['80020-310', 'Rua XV de Novembro', '700', '', 'Centro', 'Curitiba', 'PR'], ['41982210909'], ['isabela.lins@exemplo.com']],
        ['João Pedro Sales', '196137865', '2006.014.557-3', 'Rita Sales', '1987-10-02', ['funcionario', 'cliente'], ['60060-440', 'Rua Major Facundo', '500', '', 'Centro', 'Fortaleza', 'CE'], ['85981101010'], ['joao.sales@exemplo.com']],
        ['Karina Duarte Melo', '207248976', '4.318.902', 'Denise Duarte', '1993-11-19', ['cliente'], ['88010-400', 'Rua Felipe Schmidt', '390', 'Loja 3', 'Centro', 'Florianópolis', 'SC'], ['48980091111'], ['karina.melo@exemplo.com']],
        ['Leonardo Vieira Paz', '318359087', '36.552.781-5', 'Olga Vieira', '1981-12-09', ['fornecedor'], ['01001-000', 'Praça da Sé', '100', 'Lado ímpar', 'Sé', 'São Paulo', 'SP'], ['11979981212'], ['leonardo.paz@exemplo.com']],
        ['Mariana Teles Borges', '429460198', '5.207.331', 'Elza Teles', '1996-12-18', ['cliente'], ['74003-010', 'Avenida Goiás', '606', '', 'Setor Central', 'Goiânia', 'GO'], ['62978871313'], ['mariana.borges@exemplo.com']],
        ['Nicolas Barros Rey', '530571209', '2.661.908-7', 'Ivone Barros', '1970-12-27', ['funcionario'], ['69005-070', 'Avenida Eduardo Ribeiro', '520', '', 'Centro', 'Manaus', 'AM'], ['92977761414'], ['nicolas.rey@exemplo.com']],
        ['Olívia Pacheco Luz', '641682310', '3.118.724', 'Norma Pacheco', '2003-01-25', ['cliente'], ['70040-010', 'SBN Quadra 1', 'Bloco B', 'Sala 402', 'Asa Norte', 'Brasília', 'DF'], ['61976651515'], ['olivia.luz@exemplo.com']],
        ['Paulo Henrique Sá', '752793421', '44.918.205-7', 'Cleide Sá', '1968-02-12', ['fornecedor'], ['11010-150', 'Rua XV de Novembro', '95', '', 'Centro', 'Santos', 'SP'], ['13975541616'], ['paulo.sa@exemplo.com', 'vendas.sa@exemplo.com']],
        ['Quitéria Ramos Vale', '863804532', '6.330.415', 'Zélia Ramos', '1959-03-08', ['cliente'], ['66010-000', 'Avenida Presidente Vargas', '800', '', 'Campina', 'Belém', 'PA'], ['91974431717'], []],
        ['Rafael Guimarães Sol', '974915643', 'MG-18.207.944', 'Edna Guimarães', '1991-04-21', ['funcionario'], ['38400-128', 'Avenida Afonso Pena', '2400', '', 'Centro', 'Uberlândia', 'MG'], ['34973321818'], ['rafael.sol@exemplo.com']],
        ['Sabrina Fontes Cruz', '185026754', '21.774.630-8', 'Ilda Fontes', '1986-05-06', ['cliente', 'funcionario'], ['24020-005', 'Avenida Ernani do Amaral Peixoto', '300', 'Sala 705', 'Centro', 'Niterói', 'RJ'], ['21972211919'], ['sabrina.cruz@exemplo.com']],
        ['Tiago Mendes Rios', '296137865', '13.490.826-3', 'Alda Mendes', '1999-06-29', ['cliente'], ['41820-021', 'Avenida Tancredo Neves', '1632', '', 'Caminho das Árvores', 'Salvador', 'BA'], ['71971102020'], ['tiago.rios@exemplo.com']],
        ['Úrsula Peixoto Lago', '307248976', '8.412.559', 'Dalva Peixoto', '1977-07-15', ['fornecedor'], ['53020-140', 'Avenida Getúlio Vargas', '450', '', 'Bairro Novo', 'Olinda', 'PE'], ['81970092121'], ['ursula.lago@exemplo.com']],
        ['Vinícius Arruda Reis', '418359087', '39.006.412-X', 'Neide Arruda', '1994-08-04', ['cliente'], ['14010-000', 'Rua General Osório', '389', '', 'Centro', 'Ribeirão Preto', 'SP'], ['16969982222'], ['vinicius.reis@exemplo.com']],
        ['Wanda Siqueira Mota', '529460198', '3.087.661.402', 'Ruth Siqueira', '1963-09-23', ['cliente'], ['95020-360', 'Rua Sinimbu', '1755', '', 'Centro', 'Caxias do Sul', 'RS'], ['54968872323'], ['wanda.mota@exemplo.com']],
        ['Xavier Coelho Brito', '630571209', '9.551.730-4', 'Irene Coelho', '1989-10-31', ['funcionario'], ['86010-390', 'Avenida Higienópolis', '32', '', 'Centro', 'Londrina', 'PR'], ['43967762424'], ['xavier.brito@exemplo.com']],
        ['Yasmin Leite Franco', '741682310', '55.203.918-1', 'Sueli Leite', '2000-11-07', ['cliente'], ['04538-132', 'Avenida Brigadeiro Faria Lima', '2232', 'Andar 9', 'Jardim Paulistano', 'São Paulo', 'SP'], ['11966652525'], ['yasmin.franco@exemplo.com']],
        ['Zeca Moreira Pires', '852793421', '2001.556.230-9', 'Odete Moreira', '1972-12-13', ['fornecedor', 'cliente'], ['63010-010', 'Rua São Pedro', '310', '', 'Centro', 'Juazeiro do Norte', 'CE'], ['88965542626'], ['zeca.pires@exemplo.com']],
        ['Ana Beatriz Cunha', '963804532', '27.331.085-2', 'Lia Cunha', '1997-02-28', ['cliente'], null, ['11964432727'], ['ana.cunha@exemplo.com']],
        ['Caio Rezende Faro', '174915643', '4.902.117', 'Nair Rezende', '1983-06-10', ['fornecedor'], ['89010-000', 'Rua XV de Novembro', '550', '', 'Centro', 'Blumenau', 'SC'], [], ['caio.faro@exemplo.com']],
        ['Débora Pimentel Ás', '285026754', '6.118.340', 'Jane Pimentel', '1955-09-01', ['cliente'], ['75020-020', 'Rua Engenheiro Portela', '222', '', 'Centro', 'Anápolis', 'GO'], [], []],
        ['Enzo Barreto Lobo', '396137865', '48.660.729-5', 'Mara Barreto', '2004-12-24', ['funcionario'], ['13010-041', 'Rua Barão de Jaguara', '1481', 'Sala 5', 'Centro', 'Campinas', 'SP'], ['19963322828'], ['enzo.lobo@exemplo.com']],
    ];

    private const CAMPOS_DO_ENDERECO = ['cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf'];

    /**
     * No formato do corpo de POST /pessoas.
     *
     * @return list<array<string, mixed>>
     */
    public static function todas(): array
    {
        return array_map(
            static fn (array $linha): array => [
                'nome' => $linha[0],
                'cpf' => self::cpfDe($linha[1]),
                'rg' => $linha[2],
                'nome_genitora' => $linha[3],
                'data_nascimento' => $linha[4],
                'categorias' => $linha[5],
                'endereco' => $linha[6] === null ? null : array_combine(self::CAMPOS_DO_ENDERECO, $linha[6]),
                'contatos' => [...self::contatos('telefone', $linha[7]), ...self::contatos('email', $linha[8])],
            ],
            self::LINHAS,
        );
    }

    /**
     * @param list<string> $valores
     * @return list<array{tipo: string, valor: string, principal: bool}>
     */
    private static function contatos(string $tipo, array $valores): array
    {
        return array_map(
            static fn (string $valor, int $indice): array => ['tipo' => $tipo, 'valor' => $valor, 'principal' => $indice === 0],
            $valores,
            array_keys($valores),
        );
    }

    /** Completa a base de nove dígitos com os dois verificadores. */
    private static function cpfDe(string $base): string
    {
        $comPrimeiro = $base . self::digito($base);

        return $comPrimeiro . self::digito($comPrimeiro);
    }

    private static function digito(string $numeros): int
    {
        $soma = 0;
        $peso = strlen($numeros) + 1;

        foreach (str_split($numeros) as $posicao => $algarismo) {
            $soma += (int) $algarismo * ($peso - $posicao);
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }
}
