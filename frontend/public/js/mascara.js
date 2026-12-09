import { somenteDigitos } from './cpf.js';

/**
 * Aplica uma máscara preservando a posição do cursor.
 *
 * Sem isso, reescrever o value joga o cursor para o fim a cada tecla, e
 * corrigir um dígito no meio do número fica impossível. A posição é
 * recalculada contando quantos dígitos existiam antes do cursor — pontuação
 * não conta, porque a máscara muda a quantidade de pontos mesmo com os
 * mesmos dígitos.
 *
 * @param {{ value: string, selectionStart: number | null, setSelectionRange: Function }} entrada
 * @param {(valor: string) => string} formatar
 */
export function aplicarMascara(entrada, formatar) {
  const posicaoAnterior = entrada.selectionStart ?? entrada.value.length;
  const digitosAntesDoCursor = somenteDigitos(entrada.value.slice(0, posicaoAnterior)).length;
  const formatado = formatar(entrada.value);

  if (formatado === entrada.value) {
    return;
  }

  entrada.value = formatado;

  const novaPosicao = posicaoAposDigitos(formatado, digitosAntesDoCursor);
  entrada.setSelectionRange(novaPosicao, novaPosicao);
}

function posicaoAposDigitos(texto, quantidade) {
  if (quantidade === 0) {
    return 0;
  }

  let contados = 0;

  for (let indice = 0; indice < texto.length; indice += 1) {
    if (/\d/.test(texto[indice])) {
      contados += 1;

      if (contados === quantidade) {
        return indice + 1;
      }
    }
  }

  return texto.length;
}
