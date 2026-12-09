/**
 * Tela do painel. Consulta o DOM sob demanda (sem efeito colateral no import).
 */

/** @param {{ total: number | null }} dados `null` = número indisponível */
export function renderizarPainel({ total }) {
  document.querySelector('#painel-total').textContent = total === null ? '–' : String(total);
}
