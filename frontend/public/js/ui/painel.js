import { CATEGORIAS } from '../categorias.js';
import { larguraDaBarra, nomeDoMes, textoDoAniversario } from '../painel.js';
import { rotaDeEdicao } from '../rotas.js';

/**
 * Tela do painel: cartões com os totais, barras por estado e por cidade e
 * os aniversariantes do mês. Consulta o DOM sob demanda (sem efeito
 * colateral no import).
 */

function elemento(seletor) {
  return document.querySelector(seletor);
}

function criar(tag, classe, texto) {
  const no = document.createElement(tag);

  if (classe) {
    no.className = classe;
  }

  if (texto !== undefined) {
    no.textContent = texto;
  }

  return no;
}

function criarCartao(numero, legenda, aoClicar) {
  const cartao = criar(aoClicar ? 'button' : 'div', 'cartao cartao-numero');

  if (aoClicar) {
    cartao.type = 'button';
    cartao.classList.add('cartao-clicavel');
    cartao.setAttribute('aria-label', `${numero} ${legenda}: ver na lista`);
    cartao.addEventListener('click', aoClicar);
  }

  cartao.append(criar('p', 'numero', String(numero)), criar('p', 'legenda', legenda));

  return cartao;
}

function desenharCartoes(dados, aoEscolherCategoria) {
  const porCategoria = new Map((dados?.por_categoria ?? []).map((item) => [item.categoria, item.total]));
  const valor = (numero) => (dados === null ? '–' : numero ?? 0);

  elemento('#painel-cartoes').replaceChildren(
    criarCartao(valor(dados?.total), dados?.total === 1 ? 'pessoa cadastrada' : 'pessoas cadastradas'),
    ...CATEGORIAS.map((categoria) => criarCartao(
      valor(porCategoria.get(categoria.valor)),
      porCategoria.get(categoria.valor) === 1 ? categoria.rotulo.toLowerCase() : categoria.plural.toLowerCase(),
      dados === null ? null : () => aoEscolherCategoria(categoria.valor),
    )),
  );
}

/** Uma linha por item: nome, barra proporcional ao maior e o número. */
function desenharBarras(seletor, itens, rotuloDe, textoVazio) {
  const lista = elemento(seletor);

  if (itens.length === 0) {
    lista.replaceChildren(criar('li', 'painel-vazio', textoVazio));
    return;
  }

  const maximo = Math.max(...itens.map((item) => item.total));

  lista.replaceChildren(...itens.map((item) => {
    const linha = criar('li', 'barra-linha');
    const trilho = criar('div', 'barra-trilho');
    const barra = criar('div', 'barra');

    barra.style.width = `${larguraDaBarra(item.total, maximo)}%`;
    trilho.append(barra);
    linha.append(criar('span', 'barra-rotulo', rotuloDe(item)), trilho, criar('span', 'barra-total', String(item.total)));

    return linha;
  }));
}

function desenharAniversariantes(dados) {
  const mes = nomeDoMes(dados?.mes);
  const lista = elemento('#painel-aniversariantes');
  const itens = dados?.aniversariantes ?? [];

  elemento('#titulo-aniversariantes').textContent = mes === '' ? 'Aniversariantes do mês' : `Aniversariantes de ${mes}`;

  if (itens.length === 0) {
    const texto = dados === null ? 'Não foi possível carregar.' : `Ninguém faz aniversário em ${mes}.`;

    lista.replaceChildren(criar('li', 'painel-vazio', texto));
    return;
  }

  lista.replaceChildren(...itens.map((item) => {
    const linha = criar('li', 'aniversariante');
    const nome = criar('a', 'aniversariante-nome', item.nome);

    nome.href = rotaDeEdicao(item.id);
    linha.append(
      criar('span', 'aniversariante-dia', String(item.dia).padStart(2, '0')),
      nome,
      criar('span', 'aniversariante-idade', textoDoAniversario(item.idade_que_completa)),
    );

    return linha;
  }));
}

/**
 * @param {object | null} dados `data` de GET /painel; null = indisponível
 * @param {{ aoEscolherCategoria?: (categoria: string) => void }} acoes
 */
export function renderizarPainel(dados, { aoEscolherCategoria = () => {} } = {}) {
  const semEndereco = dados === null ? 'Não foi possível carregar.' : 'Nenhum endereço cadastrado ainda.';

  desenharCartoes(dados, aoEscolherCategoria);
  desenharBarras('#painel-estados', dados?.por_estado ?? [], (item) => item.uf, semEndereco);
  desenharBarras('#painel-cidades', dados?.por_cidade ?? [], (item) => `${item.cidade}/${item.uf}`, semEndereco);
  desenharAniversariantes(dados);
}
