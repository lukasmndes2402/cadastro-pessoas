import { CATEGORIAS } from './categorias.js';
import { cpfValido, somenteDigitos } from './cpf.js';
import { hojeIso, partesDaData } from './datas.js';
import { UFS } from './ufs.js';

const NOME_MINIMO = 3;
const NOME_MAXIMO = 120;
const RG_MINIMO = 4;
const RG_MAXIMO = 20;
const IDADE_MAXIMA = 130;
const PADRAO_NOME = /^[\p{L}][\p{L} '.-]*$/u;
const PADRAO_RG = /^[A-Za-z0-9./\- ]+$/;

function normalizar(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

function validarNome(valor, rotulo) {
  if (valor === '') {
    return `O ${rotulo} é obrigatório.`;
  }

  if (valor.length < NOME_MINIMO) {
    return `O ${rotulo} deve ter no mínimo ${NOME_MINIMO} caracteres.`;
  }

  if (valor.length > NOME_MAXIMO) {
    return `O ${rotulo} deve ter no máximo ${NOME_MAXIMO} caracteres.`;
  }

  if (!PADRAO_NOME.test(valor)) {
    return `O ${rotulo} contém caracteres inválidos.`;
  }

  return null;
}

function validarCpf(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CPF é obrigatório.';
  }

  if (digitos.length !== 11) {
    return 'O CPF deve conter 11 dígitos.';
  }

  if (!cpfValido(digitos)) {
    return 'O CPF informado é inválido.';
  }

  return null;
}

function validarRg(valor) {
  if (valor === '') {
    return 'O RG é obrigatório.';
  }

  if (valor.length < RG_MINIMO || valor.length > RG_MAXIMO) {
    return `O RG deve ter entre ${RG_MINIMO} e ${RG_MAXIMO} caracteres.`;
  }

  if (!PADRAO_RG.test(valor)) {
    return 'O RG contém caracteres inválidos.';
  }

  return null;
}

function validarNascimento(valor, hoje) {
  if (valor === '') {
    return 'A data de nascimento é obrigatória.';
  }

  if (!/^\d{4}-\d{2}-\d{2}$/.test(valor)) {
    return 'A data de nascimento deve estar no formato AAAA-MM-DD.';
  }

  const partes = partesDaData(valor);

  if (partes === null) {
    return 'A data de nascimento não existe no calendário.';
  }

  // Datas em AAAA-MM-DD comparam certo como texto.
  if (valor > hoje) {
    return 'A data de nascimento não pode estar no futuro.';
  }

  const limite = `${String(Number(hoje.slice(0, 4)) - IDADE_MAXIMA).padStart(4, '0')}${hoje.slice(4)}`;

  if (valor < limite) {
    return `A data de nascimento não pode ser de mais de ${IDADE_MAXIMA} anos atrás.`;
  }

  return null;
}

function validarCategorias(categorias) {
  if (!Array.isArray(categorias) || categorias.length === 0) {
    return 'Escolha pelo menos uma categoria.';
  }

  const validas = CATEGORIAS.map((categoria) => categoria.valor);

  return categorias.every((categoria) => validas.includes(categoria))
    ? null
    : 'Categoria inválida. Use cliente, fornecedor ou funcionario.';
}

/** Campos de texto do endereço: rótulo com artigo, obrigatoriedade e tamanho máximo. */
const CAMPOS_DO_ENDERECO = {
  logradouro: ['O logradouro', 'obrigatório', 120],
  numero: ['O número', 'obrigatório', 10],
  complemento: ['O complemento', null, 60],
  bairro: ['O bairro', 'obrigatório', 80],
  cidade: ['A cidade', 'obrigatória', 80],
};

/**
 * Endereço é opcional, mas completo quando informado.
 * Devolve { 'endereco.campo': mensagem }, com as mesmas chaves da API.
 */
function validarEndereco(endereco) {
  if (endereco === null || endereco === undefined) {
    return {};
  }

  const valores = { cep: somenteDigitos(endereco.cep), uf: String(endereco.uf ?? '').trim().toUpperCase() };

  Object.keys(CAMPOS_DO_ENDERECO).forEach((campo) => {
    valores[campo] = normalizar(endereco[campo]);
  });

  if (Object.values(valores).every((valor) => valor === '')) {
    return {};
  }

  const erros = {};

  if (valores.cep === '') {
    erros['endereco.cep'] = 'O CEP é obrigatório.';
  } else if (valores.cep.length !== 8) {
    erros['endereco.cep'] = 'O CEP deve conter 8 dígitos.';
  }

  Object.entries(CAMPOS_DO_ENDERECO).forEach(([campo, [rotulo, obrigatorio, maximo]]) => {
    if (valores[campo] === '' && obrigatorio !== null) {
      erros[`endereco.${campo}`] = `${rotulo} é ${obrigatorio}.`;
    } else if (valores[campo].length > maximo) {
      erros[`endereco.${campo}`] = `${rotulo} deve ter no máximo ${maximo} caracteres.`;
    }
  });

  if (valores.uf === '') {
    erros['endereco.uf'] = 'O estado é obrigatório.';
  } else if (!UFS.includes(valores.uf)) {
    erros['endereco.uf'] = 'Estado inválido. Use a sigla com duas letras, como SP.';
  }

  return erros;
}

const CONTATOS_POR_TIPO = 5;
const EMAIL_MAXIMO = 254;
const PADRAO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function validarValorDoContato(tipo, valor) {
  if (tipo === 'telefone') {
    if (valor === '') {
      return 'O telefone é obrigatório.';
    }

    return valor.length === 10 || valor.length === 11 ? null : 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
  }

  if (valor === '') {
    return 'O e-mail é obrigatório.';
  }

  if (valor.length > EMAIL_MAXIMO) {
    return `O e-mail deve ter no máximo ${EMAIL_MAXIMO} caracteres.`;
  }

  return PADRAO_EMAIL.test(valor) ? null : 'O e-mail informado é inválido.';
}

/**
 * Vários telefones e e-mails; para cada tipo presente, um principal.
 * Devolve { 'contatos.N.valor': mensagem, contatos: mensagem }, como a API.
 */
function validarContatos(contatos) {
  const erros = {};
  const vistos = new Set();
  const total = { telefone: 0, email: 0 };
  const principais = { telefone: 0, email: 0 };

  (Array.isArray(contatos) ? contatos : []).forEach((contato, indice) => {
    const { tipo } = contato;

    if (tipo !== 'telefone' && tipo !== 'email') {
      erros[`contatos.${indice}.tipo`] = 'Tipo de contato inválido. Use telefone ou email.';
      return;
    }

    const valor = tipo === 'telefone'
      ? somenteDigitos(contato.valor)
      : String(contato.valor ?? '').trim().toLowerCase();
    const chave = `${tipo}:${valor}`;
    const erro = validarValorDoContato(tipo, valor) ?? (vistos.has(chave) ? 'Este contato está repetido.' : null);

    vistos.add(chave);
    total[tipo] += 1;
    principais[tipo] += contato.principal === true ? 1 : 0;

    if (erro !== null) {
      erros[`contatos.${indice}.valor`] = erro;
    }
  });

  if (Math.max(total.telefone, total.email) > CONTATOS_POR_TIPO) {
    erros.contatos = `Informe no máximo ${CONTATOS_POR_TIPO} telefones e ${CONTATOS_POR_TIPO} e-mails.`;

    return erros;
  }

  for (const [tipo, rotulo] of [['telefone', 'telefone'], ['email', 'e-mail']]) {
    if (total[tipo] > 0 && principais[tipo] === 0) {
      erros.contatos = `Marque um ${rotulo} como principal.`;
      break;
    }

    if (principais[tipo] > 1) {
      erros.contatos = `Marque só um ${rotulo} como principal.`;
      break;
    }
  }

  return erros;
}

/**
 * Valida o formulário no navegador.
 * Devolve um objeto { campo: mensagem } — o mesmo formato usado pela API.
 *
 * `hoje` (AAAA-MM-DD) entra por parâmetro para os testes fixarem o dia.
 */
export function validarPessoa(dados, { hoje = hojeIso() } = {}) {
  const erros = {};
  const validacoes = {
    nome: validarNome(normalizar(dados.nome), 'nome'),
    cpf: validarCpf(dados.cpf),
    rg: validarRg(String(dados.rg ?? '').trim()),
    nome_genitora: validarNome(normalizar(dados.nome_genitora), 'nome da genitora'),
    data_nascimento: validarNascimento(String(dados.data_nascimento ?? '').trim(), hoje),
    categorias: validarCategorias(dados.categorias),
  };

  Object.entries(validacoes).forEach(([campo, mensagem]) => {
    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return { ...erros, ...validarEndereco(dados.endereco), ...validarContatos(dados.contatos) };
}
