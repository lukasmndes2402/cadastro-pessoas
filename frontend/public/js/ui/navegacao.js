/**
 * Troca de tela: das três <section data-tela>, só uma fica visível.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const TITULOS = {
  painel: 'Painel',
  pessoas: 'Pessoas',
  formulario: 'Cadastro',
};

/** O formulário faz parte da área "Pessoas" do menu. */
const LINK_DA_TELA = {
  painel: 'painel',
  pessoas: 'pessoas',
  formulario: 'pessoas',
};

export function mostrarTela(tela) {
  document.querySelectorAll('[data-tela]').forEach((secao) => {
    secao.hidden = secao.dataset.tela !== tela;
  });

  document.querySelectorAll('[data-link-tela]').forEach((link) => {
    if (link.dataset.linkTela === LINK_DA_TELA[tela]) {
      link.setAttribute('aria-current', 'page');
    } else {
      link.removeAttribute('aria-current');
    }
  });

  document.title = `${TITULOS[tela]} · Cadastro de Pessoas`;
  window.scrollTo(0, 0);
}
