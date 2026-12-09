import { lerRota, rotaDeEdicao, ROTA_NOVA } from '../../public/js/rotas.js';
import { afirmarIgual } from '../assertivas.js';

/**
 * Endereço das telas: `location.hash` vira { tela, id }.
 * Qualquer endereço desconhecido ou malformado cai no painel.
 */
export function testeRotas() {
  const casos = [
    ['', { tela: 'painel', id: null }, 'sem endereço abre o painel'],
    ['#', { tela: 'painel', id: null }, 'só o # abre o painel'],
    ['#/', { tela: 'painel', id: null }, '#/ abre o painel'],
    ['#/painel', { tela: 'painel', id: null }, '#/painel'],
    ['#/pessoas', { tela: 'pessoas', id: null }, '#/pessoas abre a lista'],
    ['#/pessoas/', { tela: 'pessoas', id: null }, 'barra no fim não muda a tela'],
    ['#/pessoas/nova', { tela: 'formulario', id: null }, 'nova pessoa: formulário sem id'],
    ['#/pessoas/12', { tela: 'formulario', id: 12 }, 'edição: formulário com o id como número'],
    ['#/pessoas/abc', { tela: 'painel', id: null }, 'id que não é número cai no painel'],
    ['#/pessoas/0', { tela: 'painel', id: null }, 'id zero não existe'],
    ['#/pessoas/-3', { tela: 'painel', id: null }, 'id negativo não existe'],
    ['#/pessoas/12/extra', { tela: 'painel', id: null }, 'caminho comprido demais cai no painel'],
    ['#/outra-coisa', { tela: 'painel', id: null }, 'tela desconhecida cai no painel'],
  ];

  casos.forEach(([hash, esperado, descricao]) => afirmarIgual(esperado, lerRota(hash), descricao));

  afirmarIgual('#/pessoas/12', rotaDeEdicao(12), 'rotaDeEdicao monta o endereço');
  afirmarIgual({ tela: 'formulario', id: null }, lerRota(ROTA_NOVA), 'ROTA_NOVA é lida como formulário');

  return casos.length + 2;
}
