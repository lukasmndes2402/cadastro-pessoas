/**
 * Endereço das telas. O site tem um index.html só; qual tela aparece é
 * decidido pelo trecho depois do # (location.hash).
 *
 * Função pura: não toca em window nem em document, então é testada no Node.
 */

export const ROTA_PAINEL = '#/painel';
export const ROTA_PESSOAS = '#/pessoas';
export const ROTA_NOVA = '#/pessoas/nova';

export function rotaDeEdicao(id) {
  return `${ROTA_PESSOAS}/${id}`;
}

const PAINEL = Object.freeze({ tela: 'painel', id: null });

/**
 * @param {string} hash valor de location.hash (ex.: "#/pessoas/12")
 * @returns {{ tela: 'painel' | 'pessoas' | 'formulario', id: number | null }}
 */
export function lerRota(hash) {
  const partes = String(hash ?? '')
    .replace(/^#/, '')
    .split('/')
    .filter((parte) => parte !== '');

  if (partes[0] !== 'pessoas' || partes.length > 2) {
    return { ...PAINEL };
  }

  if (partes.length === 1) {
    return { tela: 'pessoas', id: null };
  }

  if (partes[1] === 'nova') {
    return { tela: 'formulario', id: null };
  }

  // Só inteiro positivo sem zero à esquerda: o mesmo que a API aceita como id.
  return /^[1-9]\d*$/.test(partes[1])
    ? { tela: 'formulario', id: Number(partes[1]) }
    : { ...PAINEL };
}
