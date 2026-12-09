import { rotuloDaCategoria } from '../categorias.js';
import { contatoPrincipal, textoDoContato } from '../contatos.js';
import { formatarCpf } from '../cpf.js';

/**
 * Tabela de cadastros: estado de carregamento e renderização das linhas.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const TOTAL_COLUNAS = 7;

function elemento(seletor) {
  return document.querySelector(seletor);
}

export function exibirCarregando() {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  const linha = document.createElement('tr');
  const celula = document.createElement('td');
  celula.colSpan = TOTAL_COLUNAS;
  celula.className = 'tabela-carregando';
  celula.textContent = 'Carregando cadastros...';
  linha.append(celula);
  corpoTabela.append(linha);

  elemento('#estado-vazio').hidden = true;
  elemento('#contador').textContent = '';
}

export function renderizarTabela(pessoas, acoes, { filtrada = false } = {}) {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  pessoas.forEach((pessoa) => {
    corpoTabela.append(criarLinha(pessoa, acoes));
  });

  const vazio = elemento('#estado-vazio');
  vazio.hidden = pessoas.length > 0;
  vazio.textContent = filtrada
    ? 'Nenhuma pessoa nesta categoria.'
    : 'Nenhuma pessoa cadastrada ainda. Use “Nova pessoa” para começar.';

  const sufixo = filtrada ? ' nesta categoria.' : pessoas.length === 1 ? ' cadastrada.' : ' cadastradas.';
  elemento('#contador').textContent = `${pessoas.length} ${pessoas.length === 1 ? 'pessoa' : 'pessoas'}${sufixo}`;
}

function criarLinha(pessoa, acoes) {
  const linha = document.createElement('tr');
  linha.append(
    criarCelula(pessoa.nome),
    criarCelula(formatarCpf(pessoa.cpf)),
    criarCelula(pessoa.idade === null || pessoa.idade === undefined ? '–' : String(pessoa.idade)),
    criarCelula(pessoa.endereco ? `${pessoa.endereco.cidade}/${pessoa.endereco.uf}` : '–'),
    criarCelulaCategorias(pessoa.categorias ?? []),
    criarCelula(textoDoContato(
      contatoPrincipal(pessoa.contatos, 'telefone') ?? contatoPrincipal(pessoa.contatos, 'email'),
    ) || '–'),
    criarCelulaAcoes(pessoa, acoes),
  );

  return linha;
}

function criarCelula(texto) {
  const celula = document.createElement('td');
  celula.textContent = texto;

  return celula;
}

function criarCelulaCategorias(categorias) {
  const celula = document.createElement('td');
  const grupo = document.createElement('div');
  grupo.className = 'etiquetas';

  categorias.forEach((categoria) => {
    const etiqueta = document.createElement('span');
    etiqueta.className = `etiqueta etiqueta--${categoria}`;
    etiqueta.textContent = rotuloDaCategoria(categoria);
    grupo.append(etiqueta);
  });

  if (categorias.length === 0) {
    grupo.textContent = '–';
  }

  celula.append(grupo);

  return celula;
}

function criarCelulaAcoes(pessoa, { aoEditar, aoRemover }) {
  const celula = document.createElement('td');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  const botaoEditar = document.createElement('button');
  botaoEditar.type = 'button';
  botaoEditar.className = 'botao-acao';
  botaoEditar.textContent = 'Editar';
  botaoEditar.setAttribute('aria-label', `Editar ${pessoa.nome}`);
  botaoEditar.addEventListener('click', () => aoEditar(pessoa.id));

  const botaoRemover = document.createElement('button');
  botaoRemover.type = 'button';
  botaoRemover.className = 'botao-acao botao-acao--perigo';
  botaoRemover.textContent = 'Excluir';
  botaoRemover.setAttribute('aria-label', `Excluir ${pessoa.nome}`);
  botaoRemover.addEventListener('click', () => aoRemover(pessoa));

  grupo.append(botaoEditar, botaoRemover);
  celula.append(grupo);

  return celula;
}
