/**
 * Datas no navegador, sempre no formato da API (AAAA-MM-DD).
 * Funções puras: "hoje" entra por parâmetro para os testes fixarem o dia.
 */

const PADRAO_ISO = /^(\d{4})-(\d{2})-(\d{2})$/;

/** Quebra AAAA-MM-DD em números; null se o texto não for uma data que existe. */
export function partesDaData(iso) {
  const partes = PADRAO_ISO.exec(String(iso ?? ''));

  if (partes === null) {
    return null;
  }

  const [ano, mes, dia] = partes.slice(1).map(Number);
  const data = new Date(Date.UTC(ano, mes - 1, dia));
  data.setUTCFullYear(ano); // anos de 0 a 99 seriam lidos como 19xx

  const existe = data.getUTCFullYear() === ano && data.getUTCMonth() === mes - 1 && data.getUTCDate() === dia;

  return existe ? { ano, mes, dia } : null;
}

/** O dia de hoje no relógio do usuário, em AAAA-MM-DD. */
export function hojeIso(agora = new Date()) {
  const doisDigitos = (numero) => String(numero).padStart(2, '0');

  return `${agora.getFullYear()}-${doisDigitos(agora.getMonth() + 1)}-${doisDigitos(agora.getDate())}`;
}

/**
 * Idade em anos completos. Mesma regra da API: quem nasceu em 29/02 vira em
 * 1º/03 nos anos comuns. Devolve null para data ausente, inválida ou futura.
 */
export function calcularIdade(nascimentoIso, hoje = hojeIso()) {
  const nascimento = partesDaData(nascimentoIso);
  const atual = partesDaData(hoje);

  if (nascimento === null || atual === null) {
    return null;
  }

  const jaFezAniversario = atual.mes > nascimento.mes
    || (atual.mes === nascimento.mes && atual.dia >= nascimento.dia);
  const idade = atual.ano - nascimento.ano - (jaFezAniversario ? 0 : 1);

  return idade < 0 ? null : idade;
}

/** AAAA-MM-DD → dd/mm/aaaa. Texto vazio quando não há data. */
export function formatarData(iso) {
  const partes = partesDaData(iso);

  if (partes === null) {
    return '';
  }

  const doisDigitos = (numero) => String(numero).padStart(2, '0');

  return `${doisDigitos(partes.dia)}/${doisDigitos(partes.mes)}/${String(partes.ano).padStart(4, '0')}`;
}

/** "1 ano", "36 anos"; texto vazio quando não há idade. */
export function textoDaIdade(idade) {
  if (idade === null || idade === undefined) {
    return '';
  }

  return idade === 1 ? '1 ano' : `${idade} anos`;
}
