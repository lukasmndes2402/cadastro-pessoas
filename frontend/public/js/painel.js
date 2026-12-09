/**
 * Contas do painel que não dependem do DOM.
 */

const MESES = [
  'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
  'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
];

/** Menor barra desenhada para um valor maior que zero, em %. */
const LARGURA_MINIMA = 4;

/**
 * Largura da barra, em % (0 a 100), proporcional ao maior valor da lista.
 * Um valor pequeno ao lado de um grande ainda ganha uma barra visível.
 */
export function larguraDaBarra(total, maximo) {
  if (!(total > 0) || !(maximo > 0)) {
    return 0;
  }

  return Math.min(100, Math.max(LARGURA_MINIMA, Math.round((total / maximo) * 100)));
}

/** 1 → "janeiro". Texto vazio para mês que não existe. */
export function nomeDoMes(mes) {
  return MESES[mes - 1] ?? '';
}

export function textoDoAniversario(idadeQueCompleta) {
  if (idadeQueCompleta <= 0) {
    return 'nasceu este ano';
  }

  return idadeQueCompleta === 1 ? 'faz 1 ano' : `faz ${idadeQueCompleta} anos`;
}
