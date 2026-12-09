import { CATEGORIAS } from '../categorias.js';
import { formatarCpf, somenteDigitos } from '../cpf.js';
import { calcularIdade, hojeIso, textoDaIdade } from '../datas.js';

/**
 * Formulário de cadastro/edição: leitura dos campos, erros por campo
 * e eventos de digitação. Consulta o DOM sob demanda (sem efeito
 * colateral no import).
 */

function elemento(seletor) {
  return document.querySelector(seletor);
}

function campos() {
  return {
    nome: elemento('#nome'),
    cpf: elemento('#cpf'),
    rg: elemento('#rg'),
    nome_genitora: elemento('#nome_genitora'),
    data_nascimento: elemento('#data_nascimento'),
  };
}

function caixasDeCategoria() {
  return [...document.querySelectorAll('#categorias input[type="checkbox"]')];
}

/** Monta as caixas de categoria uma vez, a partir da lista de categorias.js. */
function montarCategorias() {
  const grupo = elemento('#categorias');

  grupo.replaceChildren(...CATEGORIAS.map((categoria) => {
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

export function obterDadosFormulario() {
  const entradas = campos();

  return {
    nome: entradas.nome.value,
    cpf: entradas.cpf.value,
    rg: entradas.rg.value,
    nome_genitora: entradas.nome_genitora.value,
    data_nascimento: entradas.data_nascimento.value,
    categorias: caixasDeCategoria().filter((caixa) => caixa.checked).map((caixa) => caixa.value),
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
  atualizarIdade();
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

export function configurarEventosDeFormulario() {
  const entradas = campos();

  montarCategorias();

  entradas.cpf.addEventListener('input', () => aplicarMascaraDeCpf(entradas.cpf));
  entradas.data_nascimento.addEventListener('input', atualizarIdade);

  Object.entries(entradas).forEach(([nome, entrada]) => {
    entrada.addEventListener('input', () => limparErroCampo(nome));
  });
}

/**
 * Aplica a máscara preservando a posição do cursor.
 *
 * Sem isso, reescrever o value joga o cursor para o fim a cada tecla, e
 * corrigir um dígito no meio do CPF fica impossível. A posição é recalculada
 * contando quantos dígitos existiam antes do cursor — pontuação não conta,
 * porque a máscara muda a quantidade de pontos mesmo com os mesmos dígitos.
 */
export function aplicarMascaraDeCpf(entrada) {
  const posicaoAnterior = entrada.selectionStart ?? entrada.value.length;
  const digitosAntesDoCursor = somenteDigitos(entrada.value.slice(0, posicaoAnterior)).length;
  const formatado = formatarCpf(entrada.value);

  if (formatado === entrada.value) {
    return;
  }

  entrada.value = formatado;

  const novaPosicao = posicaoAposDigitos(formatado, digitosAntesDoCursor);
  entrada.setSelectionRange(novaPosicao, novaPosicao);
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
