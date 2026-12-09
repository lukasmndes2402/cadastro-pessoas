import { testeApi } from './grupos/api.js';
import { testeCategorias } from './grupos/categorias.js';
import { testeCep } from './grupos/cep.js';
import { testeContatos } from './grupos/contatos.js';
import { testeConfig } from './grupos/config.js';
import { testeCpf } from './grupos/cpf.js';
import { testeDatas } from './grupos/datas.js';
import { testeFormulario } from './grupos/formulario.js';
import { testePainel } from './grupos/painel.js';
import { testeRotas } from './grupos/rotas.js';
import { testeValidacao } from './grupos/validacao.js';

/**
 * Suíte do frontend: módulos puros, sem DOM real e sem rede.
 *
 *   npm test                       (ou: node tests/rodar.js)
 *   bun tests/rodar.js             (navegador não envolvido)
 *   docker compose --profile testes run --rm frontend-testes
 *
 * Cada grupo devolve quantos casos rodou; o processo sai com código != 0
 * se algum grupo falhar.
 */

const testes = [
  ['cpf', testeCpf],
  ['validação', testeValidacao],
  ['api', testeApi],
  ['formulário', testeFormulario],
  ['rotas', testeRotas],
  ['config', testeConfig],
  ['datas', testeDatas],
  ['categorias', testeCategorias],
  ['cep', testeCep],
  ['contatos', testeContatos],
  ['painel', testePainel],
];

const inicio = performance.now();
let falhas = 0;
let casos = 0;

for (const [nome, funcao] of testes) {
  try {
    const quantos = await funcao();
    casos += quantos;
    console.log(`ok    ${nome} (${quantos} casos)`);
  } catch (erro) {
    falhas += 1;
    console.log(`FALHA ${nome}\n      ${String(erro.message).replaceAll('\n', '\n      ')}`);
  }
}

const duracao = (performance.now() - inicio).toFixed(1).replace('.', ',');

console.log(`\n${testes.length} grupos, ${casos} casos, ${falhas} falha(s) em ${duracao} ms`);

process.exit(falhas === 0 ? 0 : 1);
