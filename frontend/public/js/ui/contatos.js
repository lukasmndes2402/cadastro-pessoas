import {
  adicionarContato,
  alterarValor,
  contatosParaEnvio,
  formatarTelefone,
  marcarPrincipal,
  podeAdicionar,
  removerContato,
  textoDoContato,
} from '../contatos.js';
import { aplicarMascara } from '../mascara.js';

/**
 * Bloco de contatos do formulário. O estado é uma lista (ver contatos.js);
 * adicionar, remover e trocar o principal redesenham as duas listas.
 * Digitar não redesenha, para o campo não perder o foco.
 *
 * Cada linha carrega o índice dela na lista: é com ele que a API aponta o
 * erro (`contatos.2.valor`).
 */

const TIPOS = [
  { tipo: 'telefone', rotulo: 'Telefone', adicionar: '+ Adicionar telefone', placeholder: '(00) 00000-0000' },
  { tipo: 'email', rotulo: 'E-mail', adicionar: '+ Adicionar e-mail', placeholder: 'nome@exemplo.com' },
];

/** @type {{ tipo: string, valor: string, principal: boolean }[]} */
let estado = [];

function criarLinha(contato, indice, { rotulo, placeholder }) {
  const linha = document.createElement('div');
  linha.className = 'contato';

  const principal = document.createElement('label');
  principal.className = 'opcao contato-principal';

  const seletor = document.createElement('input');
  seletor.type = 'radio';
  seletor.name = `principal-${contato.tipo}`;
  seletor.checked = contato.principal;
  seletor.addEventListener('change', () => {
    estado = marcarPrincipal(estado, indice);
    desenhar();
  });

  const textoPrincipal = document.createElement('span');
  textoPrincipal.textContent = 'Principal';
  principal.append(seletor, textoPrincipal);

  const entrada = document.createElement('input');
  entrada.type = contato.tipo === 'telefone' ? 'tel' : 'email';
  entrada.className = 'contato-valor';
  entrada.value = textoDoContato(contato);
  entrada.placeholder = placeholder;
  entrada.maxLength = contato.tipo === 'telefone' ? 15 : 254;
  entrada.autocomplete = 'off';
  entrada.dataset.campo = `contatos.${indice}.valor`;
  entrada.setAttribute('aria-label', `${rotulo} ${indice + 1}`);
  entrada.addEventListener('input', () => {
    if (contato.tipo === 'telefone') {
      aplicarMascara(entrada, formatarTelefone);
    }

    estado = alterarValor(estado, indice, entrada.value);
    entrada.classList.remove('campo-invalido');
    entrada.removeAttribute('aria-invalid');
    erro.textContent = '';
    erro.hidden = true;
  });

  const remover = document.createElement('button');
  remover.type = 'button';
  remover.className = 'botao-acao botao-acao--perigo';
  remover.textContent = 'Remover';
  remover.setAttribute('aria-label', `Remover ${rotulo.toLowerCase()} ${textoDoContato(contato)}`.trim());
  remover.addEventListener('click', () => {
    estado = removerContato(estado, indice);
    desenhar();
  });

  const erro = document.createElement('p');
  erro.className = 'erro-campo';
  erro.dataset.erroDe = `contatos.${indice}.valor`;
  erro.setAttribute('role', 'alert');
  erro.hidden = true;

  linha.append(principal, entrada, remover, erro);

  return linha;
}

function desenhar({ focarNovo = null } = {}) {
  TIPOS.forEach((definicao) => {
    const grupo = document.querySelector(`#contatos-${definicao.tipo}`);
    const linhas = [];

    estado.forEach((contato, indice) => {
      if (contato.tipo === definicao.tipo) {
        linhas.push(criarLinha(contato, indice, definicao));
      }
    });

    if (linhas.length === 0) {
      const vazio = document.createElement('p');
      vazio.className = 'contatos-vazio';
      vazio.textContent = definicao.tipo === 'telefone' ? 'Nenhum telefone.' : 'Nenhum e-mail.';
      linhas.push(vazio);
    }

    const adicionar = document.createElement('button');
    adicionar.type = 'button';
    adicionar.className = 'botao-secundario botao-adicionar';
    adicionar.textContent = definicao.adicionar;
    adicionar.hidden = !podeAdicionar(estado, definicao.tipo);
    adicionar.addEventListener('click', () => {
      estado = adicionarContato(estado, definicao.tipo);
      desenhar({ focarNovo: estado.length - 1 });
    });

    grupo.replaceChildren(...linhas, adicionar);
  });

  if (focarNovo !== null) {
    document.querySelector(`[data-campo="contatos.${focarNovo}.valor"]`)?.focus();
  }
}

/** Carrega os contatos de uma pessoa (ou nenhum) no formulário. */
export function definirContatos(contatos) {
  estado = (contatos ?? []).map((contato) => ({ ...contato }));
  desenhar();
}

/**
 * Os contatos prontos para a API. As linhas em branco saem também da tela,
 * para que o índice de cada linha continue igual ao índice enviado.
 */
export function obterContatos() {
  estado = contatosParaEnvio(estado);
  desenhar();

  return estado.map((contato) => ({ ...contato }));
}
