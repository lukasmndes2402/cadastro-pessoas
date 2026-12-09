import {
  aplicarEndereco,
  CepError,
  criarCepApi,
  criarConsultaDeCep,
  formatarCep,
  mensagemDoErroDeCep,
} from '../../public/js/cep.js';
import { afirmar, afirmarIgual, capturar } from '../assertivas.js';

function resposta(payload, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: async () => {
      if (payload === undefined) {
        throw new SyntaxError('Unexpected token <');
      }

      return payload;
    },
  };
}

const SE = {
  cep: '01001-000',
  logradouro: 'Praça da Sé',
  complemento: 'lado ímpar',
  bairro: 'Sé',
  localidade: 'São Paulo',
  uf: 'SP',
};

/** Promessa que o teste resolve quando quiser: simula respostas fora de ordem. */
function adiada() {
  let resolver;
  let rejeitar;
  const promessa = new Promise((resolve, reject) => {
    resolver = resolve;
    rejeitar = reject;
  });

  return { promessa, resolver, rejeitar };
}

const umInstante = () => new Promise((resolve) => setTimeout(resolve, 0));

/**
 * CEP: máscara, cliente do ViaCEP (com fetch falso — nada aqui usa a rede)
 * e a consulta que o formulário dispara enquanto o usuário digita.
 */
export async function testeCep() {
  let casos = 0;

  [
    ['01001000', '01001-000', 'formata o CEP completo'],
    ['01001', '01001', 'até cinco dígitos fica sem traço'],
    ['010010', '01001-0', 'o traço entra a partir do sexto dígito'],
    ['01001-0009', '01001-000', 'descarta o nono dígito'],
    ['ab', '', 'ignora o que não é dígito'],
  ].forEach(([entrada, esperado, descricao]) => {
    afirmarIgual(esperado, formatarCep(entrada), descricao);
    casos += 1;
  });

  // --- cliente do ViaCEP -------------------------------------------------
  let urlPedida;
  const api = criarCepApi({
    baseUrl: 'http://viacep.teste/ws',
    fetchImpl: async (url) => {
      urlPedida = url;

      return resposta(SE);
    },
  });

  afirmarIgual(
    { logradouro: 'Praça da Sé', bairro: 'Sé', cidade: 'São Paulo', uf: 'SP' },
    await api.buscar('01001-000'),
    'buscar devolve rua, bairro, cidade e UF com os nomes do formulário',
  );
  casos += 1;
  afirmarIgual('http://viacep.teste/ws/01001000/json/', urlPedida, 'consultando o ViaCEP só com os dígitos');
  casos += 1;

  const falhas = [
    ['CEP inexistente ({"erro": true})', async () => resposta({ erro: true }), 'nao_encontrado'],
    ['CEP inexistente ({"erro": "true"})', async () => resposta({ erro: 'true' }), 'nao_encontrado'],
    ['queda de rede', async () => { throw new TypeError('Failed to fetch'); }, 'indisponivel'],
    ['HTTP 500', async () => resposta({}, 500), 'indisponivel'],
    ['HTTP 400', async () => resposta(undefined, 400), 'indisponivel'],
    ['corpo que não é JSON', async () => resposta(undefined), 'indisponivel'],
    ['JSON sem cidade nem UF', async () => resposta({ qualquer: 'coisa' }), 'indisponivel'],
    ['JSON que é null', async () => resposta(null), 'indisponivel'],
  ];

  for (const [descricao, fetchImpl, tipo] of falhas) {
    const erro = await capturar(() => criarCepApi({ fetchImpl }).buscar('01001000'));
    afirmar(`${descricao} vira CepError`, erro instanceof CepError, `recebi ${erro?.name}`);
    afirmarIgual(tipo, erro.tipo, `${descricao}: tipo ${tipo}`);
    casos += 2;
  }

  let sinalAbortado = false;
  const lenta = criarCepApi({
    tempoLimiteMs: 20,
    fetchImpl: (url, { signal }) => new Promise(() => {
      signal.addEventListener('abort', () => { sinalAbortado = true; });
    }),
  });
  const demora = await capturar(() => lenta.buscar('01001000'));
  afirmarIgual('tempo_esgotado', demora.tipo, 'ViaCEP que não responde no prazo vira tempo_esgotado');
  casos += 1;
  afirmarIgual(true, sinalAbortado, 'e a consulta pendurada é cancelada');
  casos += 1;

  let chamou = false;
  const invalido = await capturar(() => criarCepApi({
    fetchImpl: async () => {
      chamou = true;

      return resposta(SE);
    },
  }).buscar('0100'));
  afirmarIgual(['nao_encontrado', false], [invalido.tipo, chamou], 'CEP incompleto nem chega a consultar');
  casos += 1;

  ['nao_encontrado', 'indisponivel', 'tempo_esgotado'].forEach((tipo) => {
    afirmar(
      `a mensagem de ${tipo} manda preencher à mão`,
      mensagemDoErroDeCep(tipo).includes('manualmente'),
      mensagemDoErroDeCep(tipo),
    );
    casos += 1;
  });
  afirmar(
    'cada falha tem a sua mensagem',
    new Set(['nao_encontrado', 'indisponivel', 'tempo_esgotado'].map(mensagemDoErroDeCep)).size === 3,
  );
  casos += 1;
  afirmarIgual(
    mensagemDoErroDeCep('indisponivel'),
    mensagemDoErroDeCep('tipo-novo'),
    'tipo desconhecido usa a mensagem de indisponível',
  );
  casos += 1;

  // --- consulta disparada pelo formulário ---------------------------------
  const eventos = [];
  const pendentes = {};
  const consulta = criarConsultaDeCep({
    cepApi: {
      buscar: (cep) => {
        pendentes[cep] = adiada();

        return pendentes[cep].promessa;
      },
    },
    aoIniciar: (cep) => eventos.push(['iniciou', cep]),
    aoPreencher: (endereco, cep) => eventos.push(['preencheu', cep, endereco.cidade]),
    aoFalhar: (tipo, cep) => eventos.push(['falhou', cep, tipo]),
  });

  consulta.consultar('0100');
  consulta.consultar('01001-00');
  afirmarIgual([], eventos, 'CEP incompleto não consulta');
  casos += 1;

  consulta.consultar('01001-000');
  consulta.consultar('01001-000');
  afirmarIgual([['iniciou', '01001000']], eventos, 'o mesmo CEP não é consultado duas vezes seguidas');
  casos += 1;

  // O usuário troca o CEP antes de a primeira resposta chegar.
  consulta.consultar('20040-020');
  pendentes['01001000'].resolver({ logradouro: 'Praça da Sé', bairro: 'Sé', cidade: 'São Paulo', uf: 'SP' });
  await umInstante();
  afirmarIgual(
    [['iniciou', '01001000'], ['iniciou', '20040020']],
    eventos,
    'a resposta atrasada do CEP antigo não preenche nada',
  );
  casos += 1;

  pendentes['20040020'].resolver({ logradouro: '', bairro: '', cidade: 'Rio de Janeiro', uf: 'RJ' });
  await umInstante();
  afirmarIgual(['preencheu', '20040020', 'Rio de Janeiro'], eventos.at(-1), 'a resposta do CEP atual preenche');
  casos += 1;

  // Apagar um dígito enquanto a consulta está no ar também a invalida.
  consulta.consultar('30130-010');
  consulta.consultar('30130-01');
  pendentes['30130010'].resolver({ logradouro: 'x', bairro: 'y', cidade: 'Belo Horizonte', uf: 'MG' });
  await umInstante();
  afirmarIgual(['iniciou', '30130010'], eventos.at(-1), 'apagar um dígito descarta a consulta em curso');
  casos += 1;

  consulta.consultar('99999-999');
  pendentes['99999999'].rejeitar(new CepError('nao_encontrado'));
  await umInstante();
  afirmarIgual(['falhou', '99999999', 'nao_encontrado'], eventos.at(-1), 'falha chega com o tipo do erro');
  casos += 1;

  consulta.consultar('99999-999');
  afirmarIgual(['iniciou', '99999999'], eventos.at(-1), 'depois de uma falha, o mesmo CEP pode ser tentado de novo');
  casos += 1;
  pendentes['99999999'].rejeitar(new Error('qualquer outro erro'));
  await umInstante();
  afirmarIgual(['falhou', '99999999', 'indisponivel'], eventos.at(-1), 'erro inesperado conta como indisponível');
  casos += 1;

  consulta.consultar('01001-000');
  consulta.reiniciar();
  pendentes['01001000'].resolver({ logradouro: 'Praça da Sé', bairro: 'Sé', cidade: 'São Paulo', uf: 'SP' });
  await umInstante();
  afirmarIgual(['iniciou', '01001000'], eventos.at(-1), 'reiniciar (trocar de formulário) descarta a consulta em curso');
  casos += 1;

  // --- o que entra nos campos ---------------------------------------------
  afirmarIgual(
    { logradouro: 'Praça da Sé', bairro: 'Sé', cidade: 'São Paulo', uf: 'SP' },
    aplicarEndereco(
      { logradouro: 'Rua Antiga', bairro: 'Velho', cidade: 'Outra', uf: 'RJ' },
      { logradouro: 'Praça da Sé', bairro: 'Sé', cidade: 'São Paulo', uf: 'SP' },
    ),
    'o endereço encontrado substitui o que estava nos campos',
  );
  casos += 1;
  afirmarIgual(
    { logradouro: 'Rua que eu digitei', bairro: 'Centro', cidade: 'Rio de Janeiro', uf: 'RJ' },
    aplicarEndereco(
      { logradouro: 'Rua que eu digitei', bairro: 'Centro', cidade: '', uf: '' },
      { logradouro: '', bairro: '', cidade: 'Rio de Janeiro', uf: 'RJ' },
    ),
    'CEP genérico de cidade não apaga a rua e o bairro já digitados',
  );
  casos += 1;

  return casos;
}
