import { CATEGORIAS } from '../categorias.js';

/**
 * Filtro por categoria da lista: um botão "Todas" e um por categoria.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

function area() {
  return document.querySelector('#filtro-categorias');
}

function criarBotao(valor, texto, aoMudar) {
  const botao = document.createElement('button');
  botao.type = 'button';
  botao.className = 'filtro-botao';
  botao.dataset.categoria = valor;
  botao.textContent = texto;
  botao.setAttribute('aria-pressed', 'false');
  botao.addEventListener('click', () => aoMudar(valor));

  return botao;
}

/** @param {(categoria: string) => void} aoMudar recebe '' para "Todas" */
export function configurarFiltro(aoMudar) {
  area().replaceChildren(
    criarBotao('', 'Todas', aoMudar),
    ...CATEGORIAS.map((categoria) => criarBotao(categoria.valor, categoria.plural, aoMudar)),
  );
}

export function marcarFiltro(valor) {
  area().querySelectorAll('button').forEach((botao) => {
    botao.setAttribute('aria-pressed', String(botao.dataset.categoria === valor));
  });
}
