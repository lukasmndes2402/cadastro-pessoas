import { ApiError, pessoasApi } from './api.js';
import { criarCepApi, criarConsultaDeCep, mensagemDoErroDeCep } from './cep.js';
import { lerRota, rotaDeEdicao, ROTA_PESSOAS } from './rotas.js';
import { validarPessoa } from './validador.js';
import * as ui from './ui.js';

/**
 * Trava de envio: a validação roda no cliente, mas o envio é assíncrono,
 * e dois toques no botão (ou Enter repetido) disparariam dois POSTs.
 * Enquanto um envio está em curso, os seguintes são ignorados — não
 * enfileirados — e o botão fica desabilitado para o usuário ver o estado.
 */
let enviando = false;

/**
 * Número da navegação em curso. Cada troca de tela incrementa; quem volta de
 * um `await` confere se ainda é a navegação atual antes de pintar. Sem isso,
 * a resposta atrasada de uma tela preencheria a tela seguinte.
 */
let navegacaoAtual = 0;

/**
 * Trocar de tela apaga a mensagem da tela anterior — menos quando a própria
 * ação levou o usuário para lá (salvar, cadastro não encontrado): aí a
 * mensagem é justamente o resultado que ele precisa ler na tela nova.
 */
let manterMensagem = false;

/** Categoria escolhida no filtro da lista ('' = todas). Vale enquanto a página estiver aberta. */
let filtroCategoria = '';

/**
 * Consulta do CEP enquanto o usuário digita. Qualquer falha só troca a
 * linha de situação: os campos de endereço nunca ficam travados.
 */
const consultaDeCep = criarConsultaDeCep({
  cepApi: criarCepApi(),
  aoIniciar: () => ui.definirSituacaoDoCep('Buscando endereço…', 'info'),
  aoPreencher: (endereco) => {
    ui.preencherEndereco(endereco);
    ui.definirSituacaoDoCep('Endereço preenchido. Confira e complete o número.', 'sucesso');
  },
  aoFalhar: (tipo) => ui.definirSituacaoDoCep(mensagemDoErroDeCep(tipo), 'aviso'),
});

function tratarErro(erro, mensagemPadrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErros(erro.fields);
    ui.exibirMensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  ui.exibirMensagem(mensagemPadrao, 'erro');
}

function irPara(rota, { comMensagem = false } = {}) {
  manterMensagem = comMensagem;

  if (window.location.hash === rota) {
    navegar();
  } else {
    window.location.hash = rota;
  }
}

async function navegar() {
  navegacaoAtual += 1;
  const estaNavegacao = navegacaoAtual;
  const aindaAtual = () => estaNavegacao === navegacaoAtual;
  const { tela, id } = lerRota(window.location.hash);

  if (!manterMensagem) {
    ui.ocultarMensagem();
  }

  manterMensagem = false;
  ui.mostrarTela(tela);

  if (tela === 'painel') {
    await carregarPainel(aindaAtual);
  } else if (tela === 'pessoas') {
    await carregarPessoas(aindaAtual);
  } else {
    await abrirFormulario(id, aindaAtual);
  }
}

async function carregarPainel(aindaAtual) {
  // Clicar no cartão de uma categoria abre a lista já filtrada por ela.
  const acoes = {
    aoEscolherCategoria: (categoria) => {
      filtroCategoria = categoria;
      irPara(ROTA_PESSOAS);
    },
  };

  try {
    const dados = await pessoasApi.painel();

    if (aindaAtual()) {
      ui.renderizarPainel(dados, acoes);
    }
  } catch (erro) {
    if (aindaAtual()) {
      ui.renderizarPainel(null);
      tratarErro(erro, 'Não foi possível carregar o painel.');
    }
  }
}

async function carregarPessoas(aindaAtual = () => true) {
  const acoes = {
    aoEditar: (id) => irPara(rotaDeEdicao(id)),
    aoRemover: excluirPessoa,
  };

  const categoria = filtroCategoria;
  const filtrada = categoria !== '';
  // Trocar o filtro durante a carga também invalida a resposta antiga.
  const valida = () => aindaAtual() && categoria === filtroCategoria;

  ui.marcarFiltro(categoria);
  ui.exibirCarregando();

  try {
    const pessoas = await pessoasApi.listar({ categoria });

    if (valida()) {
      ui.renderizarTabela(pessoas, acoes, { filtrada });
    }
  } catch (erro) {
    if (valida()) {
      ui.renderizarTabela([], acoes, { filtrada });
      tratarErro(erro, 'Não foi possível carregar os cadastros.');
    }
  }
}

async function abrirFormulario(id, aindaAtual) {
  consultaDeCep.reiniciar();
  ui.limparFormulario();

  if (id === null) {
    return;
  }

  try {
    const pessoa = await pessoasApi.buscar(id);

    if (aindaAtual()) {
      ui.iniciarEdicao(pessoa);
    }
  } catch (erro) {
    if (aindaAtual()) {
      tratarErro(erro, 'Não foi possível carregar o cadastro.');
      irPara(ROTA_PESSOAS, { comMensagem: true });
    }
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dados = ui.obterDadosFormulario();
  const erros = validarPessoa(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErros(erros);
    ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErros();
  const id = ui.obterIdEmEdicao();

  enviando = true;
  ui.definirEnvioEmAndamento(true);

  try {
    if (id === null) {
      await pessoasApi.criar(dados);
      ui.exibirMensagem('Pessoa cadastrada com sucesso.', 'sucesso');
    } else {
      await pessoasApi.atualizar(id, dados);
      ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
    }

    irPara(ROTA_PESSOAS, { comMensagem: true });
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o cadastro.');
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirPessoa(pessoa) {
  const confirmado = window.confirm(`Excluir o cadastro de "${pessoa.nome}"?`);

  if (!confirmado) {
    return;
  }

  try {
    await pessoasApi.remover(pessoa.id);
    ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
    await carregarPessoas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o cadastro.');
  }
}

function iniciar() {
  ui.aoSubmeter(salvar);
  ui.aoCancelar(() => irPara(ROTA_PESSOAS));
  ui.configurarEventosDeFormulario({ aoDigitarCep: (valor) => consultaDeCep.consultar(valor) });
  ui.configurarFiltro((categoria) => {
    filtroCategoria = categoria;
    ui.ocultarMensagem();
    carregarPessoas();
  });
  window.addEventListener('hashchange', navegar);
  navegar();
}

iniciar();
