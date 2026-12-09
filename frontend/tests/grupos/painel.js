import { larguraDaBarra, nomeDoMes, textoDoAniversario } from '../../public/js/painel.js';
import { afirmarIgual } from '../assertivas.js';

/** Contas do painel que não dependem do DOM. */
export function testePainel() {
  const larguras = [
    [12, 12, 100, 'o maior valor ocupa a barra inteira'],
    [6, 12, 50, 'metade do maior, metade da barra'],
    [1, 400, 4, 'valor pequeno ao lado de um grande continua visível'],
    [0, 12, 0, 'zero não tem barra'],
    [0, 0, 0, 'sem dados não divide por zero'],
    [5, 0, 0, 'máximo zero não divide por zero'],
    [15, 12, 100, 'nunca passa de 100'],
    [-3, 12, 0, 'negativo conta como zero'],
  ];

  larguras.forEach(([total, maximo, esperado, descricao]) => {
    afirmarIgual(esperado, larguraDaBarra(total, maximo), descricao);
  });

  afirmarIgual('dezembro', nomeDoMes(12), 'mês 12 é dezembro');
  afirmarIgual('março', nomeDoMes(3), 'mês 3 é março, com cedilha');
  afirmarIgual('', nomeDoMes(13), 'mês inexistente vira texto vazio');
  afirmarIgual('', nomeDoMes(undefined), 'mês ausente vira texto vazio');

  afirmarIgual('faz 41 anos', textoDoAniversario(41), 'idade no plural');
  afirmarIgual('faz 1 ano', textoDoAniversario(1), 'um ano no singular');
  afirmarIgual('nasceu este ano', textoDoAniversario(0), 'quem nasceu este ano não "faz 0 anos"');

  return larguras.length + 7;
}
