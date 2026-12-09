import { CATEGORIAS } from '../categorias.js';
import { aplicarEndereco, formatarCep } from '../cep.js';
import { formatarCpf, somenteDigitos } from '../cpf.js';
import { calcularIdade, hojeIso, textoDaIdade } from '../datas.js';
import { UFS } from '../ufs.js';

/**
 * Formulário de cadastro/edição: leitura dos campos, erros por campo
 * e eventos de digitação. Consulta o DOM sob demanda (sem efeito
 * colateral no import).
 */

const CAMPOS_DO_ENDERECO = ['cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf'];

function elemento(seletor) {
  return document.querySelector(seletor);
}

/**
 * Entradas do formulário pela chave de erro que a API usa
 * (`nome`, `endereco.cep`…): é por ela que um erro acha o seu campo.
 */
function campos() {
  const entradas = {
    nome: elemento('#nome'),
    cpf: elemento('#cpf'),
    rg: elemento('#rg'),
    nome_genitora: elemento('#nome_genitora'),
    data_nascimento: elemento('#data_nascimento'),
  };

  CAMPOS_DO_ENDERECO.forEach((campo) => {
    entradas[`endereco.${campo}`] = elemento(`#endereco-${campo}`);
  });

  return entradas;
}

function caixasDeCategoria() {
  return [...document.querySelectorAll('#categorias input[type="checkbox"]')];
}

/** Monta as caixas de categoria uma vez, a partir da lista de categorias.js. */
function montarCategorias() {
  elemento('#categorias').replaceChildren(...CATEGORIAS.map((categoria) => {
    const rotulo = document.createElement('label');
    rotulo.className = 'opcao';

    const caixa = document.createElement('input');
    caixa.type = 'checkbox';
    caixa.name = 'categorias';
    caixa.value = categoria.valor;
    caixa.addEventListener('change', () => limparErroCampo('categorias'));

    const texto = document.createElement('span');
    texto.textContent = categoria.rotulo;

    rotulo.append(caixa, texto);

    return rotulo;
  }));
}

/** Preenche a lista de estados uma vez, a partir de ufs.js. */
function montarUfs() {
  const lista = elemento('#endereco-uf');
  const vazia = document.createElement('option');
  vazia.value = '';
  vazia.textContent = 'UF';

  lista.replaceChildren(vazia, ...UFS.map((uf) => {
    const opcao = document.createElement('option');
    opcao.value = uf;
    opcao.textContent = uf;

    return opcao;
  }));
}

/** O endereço como a API espera; null quando nenhum campo foi preenchido. */
function obterEndereco() {
  const entradas = campos();
  const endereco = {};

  CAMPOS_DO_ENDERECO.forEach((campo) => {
    endereco[campo] = entradas[`endereco.${campo}`].value.trim();
  });

  return Object.values(endereco).every((valor) => valor === '') ? null : endereco;
}

export function obterDadosFormulario() {
  const entradas = campos();

  return {
    nome: entradas.nome.value,
    cpf: entradas.cpf.value,
    rg: entradas.rg.value,
    nome_genitora: entradas.nome_genitora.value,
    data_nascimento: entradas.data_nascimento.value,
    categorias: caixasDeCategoria().filter((caixa) => caixa.checked).map((caixa) => caixa.value),
    endereco: obterEndereco(),
  };
}

export function obterIdEmEdicao() {
  const valor = elemento('#pessoa-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormulario() {
  elemento('#form-pessoa').reset();
  elemento('#pessoa-id').value = '';
  limparErros();
  campos().data_nascimento.max = hojeIso();
  atualizarIdade();
  definirSituacaoDoCep('');
  elemento('#titulo-formulario').textContent = 'Nova pessoa';
  elemento('#botao-salvar').textContent = 'Cadastrar';
}

export function iniciarEdicao(pessoa) {
  const entradas = campos();

  elemento('#pessoa-id').value = String(pessoa.id);
  entradas.nome.value = pessoa.nome;
  entradas.cpf.value = formatarCpf(pessoa.cpf);
  entradas.rg.value = pessoa.rg;
  entradas.nome_genitora.value = pessoa.nome_genitora;
  entradas.data_nascimento.value = pessoa.data_nascimento ?? '';
  caixasDeCategoria().forEach((caixa) => {
    caixa.checked = (pessoa.categorias ?? []).includes(caixa.value);
  });

  CAMPOS_DO_ENDERECO.forEach((campo) => {
    const valor = pessoa.endereco?.[campo] ?? '';

    entradas[`endereco.${campo}`].value = campo === 'cep' ? formatarCep(valor) : valor;
  });

  atualizarIdade();
  definirSituacaoDoCep('');
  limparErros();

  elemento('#titulo-formulario').textContent = `Editar pessoa #${pessoa.id}`;
  elemento('#botao-salvar').textContent = 'Salvar alterações';
  entradas.nome.focus({ preventScroll: true });
}

/** Mostra a idade ao lado do rótulo enquanto a data é digitada. */
function atualizarIdade() {
  const idade = calcularIdade(elemento('#data_nascimento').value);

  elemento('#idade-calculada').textContent = idade === null ? '' : `(${textoDaIdade(idade)})`;
}

/**
 * Linha de situação sob o CEP ("Buscando…", "preenchido", falha).
 * @param {'info' | 'sucesso' | 'aviso'} tipo
 */
export function definirSituacaoDoCep(texto, tipo = 'info') {
  const situacao = elemento('#cep-situacao');

  situacao.textContent = texto;
  situacao.className = `situacao-campo situacao-campo--${tipo}`;
  situacao.hidden = texto === '';
}

/**
 * Põe nos campos o endereço encontrado pelo CEP. Os campos continuam
 * editáveis: o que veio do ViaCEP pode ser corrigido à mão.
 */
export function preencherEndereco(encontrado) {
  const entradas = campos();
  const ler = (campo) => entradas[`endereco.${campo}`].value;
  const novo = aplicarEndereco(
    { logradouro: ler('logradouro'), bairro: ler('bairro'), cidade: ler('cidade'), uf: ler('uf') },
    encontrado,
  );

  Object.entries(novo).forEach(([campo, valor]) => {
    entradas[`endereco.${campo}`].value = valor;
    limparErroCampo(`endereco.${campo}`);
  });

  // Rua em branco (CEP genérico de cidade) pede a rua; senão, o número.
  entradas[novo.logradouro === '' ? 'endereco.logradouro' : 'endereco.numero'].focus();
}

export function mostrarErros(erros) {
  const entradas = campos();
  limparErros();
  let primeiroCampo = null;

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const entrada = entradas[campo];
    const textoErro = document.querySelector(`[data-erro-de="${campo}"]`);

    if (textoErro) {
      textoErro.textContent = mensagem;
      textoErro.hidden = false;
    }

    if (entrada) {
      entrada.classList.add('campo-invalido');
      entrada.setAttribute('aria-invalid', 'true');
      primeiroCampo ??= entrada;
    }
  });

  primeiroCampo?.focus();
}

export function limparErros() {
  Object.values(campos()).forEach((entrada) => {
    entrada.classList.remove('campo-invalido');
    entrada.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-de]').forEach((textoErro) => {
    textoErro.textContent = '';
    textoErro.hidden = true;
  });
}

export function aoSubmeter(handler) {
  elemento('#form-pessoa').addEventListener('submit', handler);
}

/**
 * Estado visual do envio: o botão desabilitado impede o clique duplo e o
 * aria-busy avisa a tecnologia assistiva que a requisição está em curso.
 */
export function definirEnvioEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function aoCancelar(handler) {
  elemento('#botao-cancelar').addEventListener('click', handler);
}

/**
 * @param {{ aoDigitarCep?: (valor: string) => void }} opcoes
 *   aoDigitarCep recebe o valor do campo a cada tecla, já com a máscara
 */
export function configurarEventosDeFormulario({ aoDigitarCep = () => {} } = {}) {
  montarCategorias();
  montarUfs();

  const entradas = campos();

  entradas.cpf.addEventListener('input', () => aplicarMascaraDeCpf(entradas.cpf));
  entradas.data_nascimento.addEventListener('input', atualizarIdade);
  entradas['endereco.cep'].addEventListener('input', () => {
    aplicarMascara(entradas['endereco.cep'], formatarCep);
    definirSituacaoDoCep('');
    aoDigitarCep(entradas['endereco.cep'].value);
  });

  Object.entries(entradas).forEach(([nome, entrada]) => {
    entrada.addEventListener('input', () => limparErroCampo(nome));
  });
}

/**
 * Aplica uma máscara preservando a posição do cursor.
 *
 * Sem isso, reescrever o value joga o cursor para o fim a cada tecla, e
 * corrigir um dígito no meio do número fica impossível. A posição é
 * recalculada contando quantos dígitos existiam antes do cursor — pontuação
 * não conta, porque a máscara muda a quantidade de pontos mesmo com os
 * mesmos dígitos.
 */
export function aplicarMascara(entrada, formatar) {
  const posicaoAnterior = entrada.selectionStart ?? entrada.value.length;
  const digitosAntesDoCursor = somenteDigitos(entrada.value.slice(0, posicaoAnterior)).length;
  const formatado = formatar(entrada.value);

  if (formatado === entrada.value) {
    return;
  }

  entrada.value = formatado;

  const novaPosicao = posicaoAposDigitos(formatado, digitosAntesDoCursor);
  entrada.setSelectionRange(novaPosicao, novaPosicao);
}

export function aplicarMascaraDeCpf(entrada) {
  aplicarMascara(entrada, formatarCpf);
}

function posicaoAposDigitos(texto, quantidade) {
  if (quantidade === 0) {
    return 0;
  }

  let contados = 0;

  for (let indice = 0; indice < texto.length; indice += 1) {
    if (/\d/.test(texto[indice])) {
      contados += 1;

      if (contados === quantidade) {
        return indice + 1;
      }
    }
  }

  return texto.length;
}

function limparErroCampo(campo) {
  const entrada = campos()[campo];
  const textoErro = document.querySelector(`[data-erro-de="${campo}"]`);

  entrada?.classList.remove('campo-invalido');
  entrada?.removeAttribute('aria-invalid');

  if (textoErro) {
    textoErro.textContent = '';
    textoErro.hidden = true;
  }
}
