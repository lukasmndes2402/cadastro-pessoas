import { calcularIdade, formatarData, hojeIso } from '../../public/js/datas.js';
import { afirmarIgual } from '../assertivas.js';

/**
 * Datas no navegador: a idade mostrada enquanto se digita tem de bater com
 * a que a API calcula (mesmos casos de backend/tests/grupos/idade.php).
 */
export function testeDatas() {
  const idades = [
    ['1990-05-12', '2026-12-09', 36, 'depois do aniversário do ano'],
    ['1990-05-12', '2026-05-11', 35, 'na véspera do aniversário ainda não virou'],
    ['1990-05-12', '2026-05-12', 36, 'no dia do aniversário já virou'],
    ['2026-12-09', '2026-12-09', 0, 'quem nasceu hoje tem zero anos'],
    ['2000-02-29', '2023-02-28', 22, 'nascido em 29/02: em ano comum, dia 28 ainda não virou'],
    ['2000-02-29', '2023-03-01', 23, 'nascido em 29/02: em ano comum, vira em 1º de março'],
    ['2000-02-29', '2024-02-29', 24, 'nascido em 29/02: em ano bissexto, vira no dia'],
    ['2026-12-10', '2026-12-09', null, 'data no futuro não tem idade'],
    ['', '2026-12-09', null, 'sem data não há idade'],
    [null, '2026-12-09', null, 'null não há idade'],
    ['12/05/1990', '2026-12-09', null, 'formato errado não há idade'],
    ['2023-02-30', '2026-12-09', null, 'data que não existe não há idade'],
  ];

  idades.forEach(([nascimento, hoje, esperada, descricao]) => {
    afirmarIgual(esperada, calcularIdade(nascimento, hoje), descricao);
  });

  afirmarIgual('12/05/1990', formatarData('1990-05-12'), 'formata AAAA-MM-DD como dd/mm/aaaa');
  afirmarIgual('', formatarData(null), 'data ausente vira texto vazio');
  afirmarIgual('', formatarData('abc'), 'texto que não é data vira vazio');
  afirmarIgual('2026-01-05', hojeIso(new Date(2026, 0, 5, 23, 30)), 'hojeIso usa o dia local, com zeros à esquerda');

  return idades.length + 4;
}
