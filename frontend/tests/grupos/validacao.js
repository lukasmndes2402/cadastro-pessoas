import { validarPessoa } from '../../public/js/validador.js';
import { afirmarIgual } from '../assertivas.js';

function dadosValidos(troca = {}) {
  return {
    nome: 'Maria da Silva',
    cpf: '111.444.777-35',
    rg: 'MG-1234',
    nome_genitora: 'Ana Lima',
    data_nascimento: '1990-05-12',
    categorias: ['cliente'],
    ...troca,
  };
}

/**
 * Validação do formulário: mesmas regras e mesmas mensagens do backend.
 * Se as duas camadas divergirem, o usuário vê o erro só depois do POST.
 */
export function testeValidacao() {
  let casos = 0;

  afirmarIgual({}, validarPessoa(dadosValidos()), 'aceita os quatro campos válidos');
  casos += 1;
  afirmarIgual({}, validarPessoa(dadosValidos({
    nome: '  Maria   da   Silva  ',
    nome_genitora: ' Ana\tLima ',
  })), 'colapsa espaços repetidos nos nomes');
  casos += 1;

  const HOJE = { hoje: '2026-12-09' };

  const recusas = [
    ['nome vazio', { nome: '' }, 'nome', 'O nome é obrigatório.'],
    ['nome curto', { nome: 'Jo' }, 'nome', 'O nome deve ter no mínimo 3 caracteres.'],
    ['nome com número', { nome: 'Maria 2' }, 'nome', 'O nome contém caracteres inválidos.'],
    ['nome longo demais', { nome: 'a'.repeat(121) }, 'nome', 'O nome deve ter no máximo 120 caracteres.'],
    ['cpf vazio', { cpf: '' }, 'cpf', 'O CPF é obrigatório.'],
    ['cpf curto', { cpf: '123' }, 'cpf', 'O CPF deve conter 11 dígitos.'],
    ['cpf com verificador errado', { cpf: '111.444.777-36' }, 'cpf', 'O CPF informado é inválido.'],
    ['rg vazio', { rg: '' }, 'rg', 'O RG é obrigatório.'],
    ['rg curto', { rg: '123' }, 'rg', 'O RG deve ter entre 4 e 20 caracteres.'],
    ['rg com símbolo', { rg: 'MG@1234' }, 'rg', 'O RG contém caracteres inválidos.'],
    ['genitora vazia', { nome_genitora: '' }, 'nome_genitora', 'O nome da genitora é obrigatório.'],
    ['genitora curta', { nome_genitora: 'Al' }, 'nome_genitora', 'O nome da genitora deve ter no mínimo 3 caracteres.'],
    ['nascimento vazio', { data_nascimento: '' }, 'data_nascimento', 'A data de nascimento é obrigatória.'],
    ['nascimento no formato brasileiro', { data_nascimento: '12/05/1990' }, 'data_nascimento', 'A data de nascimento deve estar no formato AAAA-MM-DD.'],
    ['nascimento em 30 de fevereiro', { data_nascimento: '2023-02-30' }, 'data_nascimento', 'A data de nascimento não existe no calendário.'],
    ['nascimento amanhã', { data_nascimento: '2026-12-10' }, 'data_nascimento', 'A data de nascimento não pode estar no futuro.'],
    ['nenhuma categoria', { categorias: [] }, 'categorias', 'Escolha pelo menos uma categoria.'],
    ['categorias ausentes', { categorias: undefined }, 'categorias', 'Escolha pelo menos uma categoria.'],
    ['categoria desconhecida', { categorias: ['cliente', 'socio'] }, 'categorias', 'Categoria inválida. Use cliente, fornecedor ou funcionario.'],
    ['nascimento há mais de 130 anos', { data_nascimento: '1896-12-08' }, 'data_nascimento', 'A data de nascimento não pode ser de mais de 130 anos atrás.'],
  ];

  recusas.forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarPessoa(dadosValidos(troca), HOJE), `recusa ${descricao}`);
    casos += 1;
  });

  const endereco = (troca = {}) => ({
    cep: '01001-000',
    logradouro: 'Praça da Sé',
    numero: '100',
    complemento: '',
    bairro: 'Sé',
    cidade: 'São Paulo',
    uf: 'SP',
    ...troca,
  });
  const comEndereco = (valor) => validarPessoa(dadosValidos({ endereco: valor }), HOJE);

  afirmarIgual({}, comEndereco(null), 'sem endereço é válido');
  casos += 1;
  afirmarIgual({}, comEndereco(endereco()), 'endereço completo é válido');
  casos += 1;
  afirmarIgual({}, comEndereco(endereco({ cep: '', logradouro: '', numero: '', bairro: '', cidade: '', uf: '' })), 'todos os campos vazios é o mesmo que sem endereço');
  casos += 1;

  [
    ['cep vazio', { cep: '' }, 'endereco.cep', 'O CEP é obrigatório.'],
    ['cep curto', { cep: '0100' }, 'endereco.cep', 'O CEP deve conter 8 dígitos.'],
    ['logradouro vazio', { logradouro: ' ' }, 'endereco.logradouro', 'O logradouro é obrigatório.'],
    ['número vazio', { numero: '' }, 'endereco.numero', 'O número é obrigatório.'],
    ['número longo', { numero: '1'.repeat(11) }, 'endereco.numero', 'O número deve ter no máximo 10 caracteres.'],
    ['complemento longo', { complemento: 'a'.repeat(61) }, 'endereco.complemento', 'O complemento deve ter no máximo 60 caracteres.'],
    ['bairro vazio', { bairro: '' }, 'endereco.bairro', 'O bairro é obrigatório.'],
    ['cidade vazia', { cidade: '' }, 'endereco.cidade', 'A cidade é obrigatória.'],
    ['cidade longa', { cidade: 'a'.repeat(81) }, 'endereco.cidade', 'A cidade deve ter no máximo 80 caracteres.'],
    ['uf vazia', { uf: '' }, 'endereco.uf', 'O estado é obrigatório.'],
    ['uf que não existe', { uf: 'XX' }, 'endereco.uf', 'Estado inválido. Use a sigla com duas letras, como SP.'],
  ].forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, comEndereco(endereco(troca)), `recusa endereço com ${descricao}`);
    casos += 1;
  });

  afirmarIgual(
    ['endereco.logradouro', 'endereco.numero', 'endereco.bairro', 'endereco.cidade', 'endereco.uf'],
    Object.keys(comEndereco({ cep: '01001-000' })),
    'endereço só com CEP aponta cada campo que falta',
  );
  casos += 1;

  const tel = (valor, principal = false) => ({ tipo: 'telefone', valor, principal });
  const email = (valor, principal = false) => ({ tipo: 'email', valor, principal });
  const comContatos = (contatos) => validarPessoa(dadosValidos({ contatos }), HOJE);

  afirmarIgual({}, comContatos([]), 'sem contatos é válido');
  casos += 1;
  afirmarIgual({}, comContatos([tel('11988887777', true), tel('1138887777'), email('ana@exemplo.com', true)]), 'vários contatos com um principal de cada tipo');
  casos += 1;

  [
    ['telefone curto', [tel('988887777', true)], { 'contatos.0.valor': 'O telefone deve ter 10 ou 11 dígitos, com DDD.' }],
    ['e-mail sem arroba', [email('ana.exemplo.com', true)], { 'contatos.0.valor': 'O e-mail informado é inválido.' }],
    ['e-mail sem ponto no domínio', [email('ana@exemplo', true)], { 'contatos.0.valor': 'O e-mail informado é inválido.' }],
    ['erro na segunda linha', [tel('11988887777', true), tel('123')], { 'contatos.1.valor': 'O telefone deve ter 10 ou 11 dígitos, com DDD.' }],
    ['telefone repetido', [tel('11988887777', true), tel('(11) 98888-7777')], { 'contatos.1.valor': 'Este contato está repetido.' }],
    ['e-mail repetido com maiúsculas', [email('ana@exemplo.com', true), email('ANA@exemplo.com')], { 'contatos.1.valor': 'Este contato está repetido.' }],
    ['nenhum telefone principal', [tel('11988887777'), tel('1138887777')], { contatos: 'Marque um telefone como principal.' }],
    ['dois e-mails principais', [email('ana@exemplo.com', true), email('bia@exemplo.com', true)], { contatos: 'Marque só um e-mail como principal.' }],
    ['seis telefones', Array.from({ length: 6 }, (_, n) => tel(`1198888000${n}`, n === 0)), { contatos: 'Informe no máximo 5 telefones e 5 e-mails.' }],
  ].forEach(([descricao, contatos, esperado]) => {
    afirmarIgual(esperado, comContatos(contatos), `recusa contatos: ${descricao}`);
    casos += 1;
  });

  const tudoErrado = validarPessoa({ nome: '', cpf: '', rg: '', nome_genitora: '' });

  afirmarIgual(
    ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'categorias'],
    Object.keys(tudoErrado),
    'devolve um erro por campo, todos de uma vez',
  );
  casos += 1;

  ['2026-12-09', '1896-12-09', '2000-02-29'].forEach((data) => {
    afirmarIgual({}, validarPessoa(dadosValidos({ data_nascimento: data }), HOJE), `aceita nascimento em ${data}`);
    casos += 1;
  });

  return casos;
}
