import { somenteDigitos } from './cpf.js';

/**
 * CEP: máscara, consulta ao ViaCEP e a regra de quando consultar.
 *
 * A consulta é uma conveniência, nunca uma dependência: qualquer falha
 * (CEP inexistente, serviço fora do ar, demora) vira um CepError com um tipo,
 * e quem chama mostra a mensagem e deixa o usuário preencher à mão.
 */

const TAMANHO_DO_CEP = 8;

export function formatarCep(valor) {
  const digitos = somenteDigitos(valor).slice(0, TAMANHO_DO_CEP);

  return digitos.length > 5 ? `${digitos.slice(0, 5)}-${digitos.slice(5)}` : digitos;
}

export class CepError extends Error {
  /** @param {'nao_encontrado' | 'indisponivel' | 'tempo_esgotado'} tipo */
  constructor(tipo) {
    super(mensagemDoErroDeCep(tipo));
    this.name = 'CepError';
    this.tipo = tipo;
  }
}

const MENSAGENS = {
  nao_encontrado: 'CEP não encontrado. Confira o número ou preencha o endereço manualmente.',
  indisponivel: 'Não foi possível consultar o CEP agora. Preencha o endereço manualmente.',
  tempo_esgotado: 'A consulta do CEP demorou demais. Preencha o endereço manualmente.',
};

export function mensagemDoErroDeCep(tipo) {
  return MENSAGENS[tipo] ?? MENSAGENS.indisponivel;
}

/**
 * Cliente do ViaCEP. `fetchImpl` entra por parâmetro para os testes não
 * usarem a rede, como em api.js.
 */
export function criarCepApi({
  fetchImpl = (entrada, opcoes) => globalThis.fetch(entrada, opcoes),
  baseUrl = 'https://viacep.com.br/ws',
  tempoLimiteMs = 5000,
} = {}) {
  async function buscar(cep) {
    const digitos = somenteDigitos(cep);

    if (digitos.length !== TAMANHO_DO_CEP) {
      throw new CepError('nao_encontrado');
    }

    const controle = new AbortController();
    let temporizador;

    // A corrida garante o prazo mesmo se o fetch ignorar o sinal de cancelar.
    const prazo = new Promise((resolve, reject) => {
      temporizador = setTimeout(() => {
        controle.abort();
        reject(new CepError('tempo_esgotado'));
      }, tempoLimiteMs);
    });

    let payload;

    try {
      payload = await Promise.race([
        (async () => {
          const response = await fetchImpl(`${baseUrl}/${digitos}/json/`, { signal: controle.signal });

          if (!response.ok) {
            throw new CepError('indisponivel');
          }

          return response.json();
        })(),
        prazo,
      ]);
    } catch (erro) {
      // Rede caída, corpo que não é JSON etc.: tudo "indisponível".
      throw erro instanceof CepError ? erro : new CepError('indisponivel');
    } finally {
      clearTimeout(temporizador);
    }

    // O ViaCEP responde 200 com {"erro": true} (ou "true") para CEP inexistente.
    if (payload?.erro === true || payload?.erro === 'true') {
      throw new CepError('nao_encontrado');
    }

    if (typeof payload?.localidade !== 'string' || typeof payload?.uf !== 'string') {
      throw new CepError('indisponivel');
    }

    return {
      logradouro: String(payload.logradouro ?? ''),
      bairro: String(payload.bairro ?? ''),
      cidade: payload.localidade,
      uf: payload.uf,
    };
  }

  return { buscar };
}

/**
 * Decide quando consultar, enquanto o usuário digita o CEP:
 * só com 8 dígitos, sem repetir o CEP que acabou de ser consultado e sem
 * deixar uma resposta atrasada preencher o endereço de outro CEP.
 */
export function criarConsultaDeCep({ cepApi, aoIniciar, aoPreencher, aoFalhar }) {
  /** Dígitos do CEP consultado por último; '' quando não há consulta válida. */
  let cepAtual = '';

  async function consultar(valorDoCampo) {
    const cep = somenteDigitos(valorDoCampo);

    if (cep.length !== TAMANHO_DO_CEP) {
      cepAtual = ''; // invalida a consulta em curso, se houver
      return;
    }

    if (cep === cepAtual) {
      return;
    }

    cepAtual = cep;
    aoIniciar(cep);

    try {
      const endereco = await cepApi.buscar(cep);

      if (cepAtual === cep) {
        aoPreencher(endereco, cep);
      }
    } catch (erro) {
      if (cepAtual === cep) {
        cepAtual = ''; // permite tentar o mesmo CEP de novo
        aoFalhar(erro instanceof CepError ? erro.tipo : 'indisponivel', cep);
      }
    }
  }

  /** Esquece o CEP atual: usado ao abrir ou limpar o formulário. */
  function reiniciar() {
    cepAtual = '';
  }

  return { consultar, reiniciar };
}

/**
 * O que vai para os campos depois da consulta. Campo que o ViaCEP devolveu
 * vazio (CEP genérico de cidade não tem rua nem bairro) mantém o que o
 * usuário já tinha digitado.
 */
export function aplicarEndereco(atual, encontrado) {
  const resultado = {};

  ['logradouro', 'bairro', 'cidade', 'uf'].forEach((campo) => {
    resultado[campo] = encontrado[campo] !== '' ? encontrado[campo] : atual[campo];
  });

  return resultado;
}
