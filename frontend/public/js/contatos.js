import { somenteDigitos } from './cpf.js';

/**
 * Contatos de uma pessoa como estado puro: listas de
 * { tipo: 'telefone' | 'email', valor, principal }. Cada função devolve uma
 * lista nova; a tela (ui/contatos.js) só desenha o resultado.
 *
 * Regra que todas preservam: para cada tipo com pelo menos um contato,
 * exatamente um é o principal.
 */

export const LIMITE_POR_TIPO = 5;

/** (11) 98888-7777 para celular, (11) 3888-7777 para fixo. */
export function formatarTelefone(valor) {
  const digitos = somenteDigitos(valor).slice(0, 11);

  if (digitos.length <= 2) {
    return digitos === '' ? '' : `(${digitos}`;
  }

  const ddd = digitos.slice(0, 2);
  const numero = digitos.slice(2);
  const corte = digitos.length === 11 ? 5 : 4;

  return numero.length <= corte
    ? `(${ddd}) ${numero}`
    : `(${ddd}) ${numero.slice(0, corte)}-${numero.slice(corte)}`;
}

function doTipo(lista, tipo) {
  return lista.filter((contato) => contato.tipo === tipo);
}

/** Se um tipo ficou sem principal, o primeiro dele assume. */
function garantirPrincipais(lista) {
  const semPrincipal = new Set(
    ['telefone', 'email'].filter((tipo) => !doTipo(lista, tipo).some((contato) => contato.principal)),
  );

  return lista.map((contato) => {
    if (!semPrincipal.has(contato.tipo)) {
      return contato;
    }

    semPrincipal.delete(contato.tipo);

    return { ...contato, principal: true };
  });
}

export function podeAdicionar(lista, tipo) {
  return doTipo(lista, tipo).length < LIMITE_POR_TIPO;
}

export function adicionarContato(lista, tipo) {
  if (!podeAdicionar(lista, tipo)) {
    return lista;
  }

  return [...lista, { tipo, valor: '', principal: doTipo(lista, tipo).length === 0 }];
}

export function removerContato(lista, indice) {
  if (indice < 0 || indice >= lista.length) {
    return lista;
  }

  return garantirPrincipais(lista.filter((_, posicao) => posicao !== indice));
}

export function marcarPrincipal(lista, indice) {
  const tipo = lista[indice]?.tipo;

  return lista.map((contato, posicao) => (
    contato.tipo === tipo ? { ...contato, principal: posicao === indice } : contato
  ));
}

export function alterarValor(lista, indice, valor) {
  return lista.map((contato, posicao) => (posicao === indice ? { ...contato, valor } : contato));
}

/**
 * A lista como vai para a API: sem as linhas em branco (o usuário clicou em
 * "adicionar" e não digitou), telefone só com dígitos, e-mail aparado e em
 * minúsculas, e um principal por tipo.
 */
export function contatosParaEnvio(lista) {
  const preenchidos = lista
    .map((contato) => ({
      ...contato,
      valor: contato.tipo === 'telefone'
        ? somenteDigitos(contato.valor)
        : String(contato.valor ?? '').trim().toLowerCase(),
    }))
    .filter((contato) => contato.valor !== '');

  return garantirPrincipais(preenchidos);
}

export function contatoPrincipal(lista, tipo) {
  return (lista ?? []).find((contato) => contato.tipo === tipo && contato.principal) ?? null;
}

/** Como o contato aparece na tela. */
export function textoDoContato(contato) {
  if (!contato) {
    return '';
  }

  return contato.tipo === 'telefone' ? formatarTelefone(contato.valor) : contato.valor;
}
