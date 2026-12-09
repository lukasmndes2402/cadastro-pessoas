import {
  adicionarContato,
  alterarValor,
  contatoPrincipal,
  contatosParaEnvio,
  formatarTelefone,
  LIMITE_POR_TIPO,
  marcarPrincipal,
  podeAdicionar,
  removerContato,
  textoDoContato,
} from '../../public/js/contatos.js';
import { afirmarIgual } from '../assertivas.js';

const tel = (valor, principal = false) => ({ tipo: 'telefone', valor, principal });
const email = (valor, principal = false) => ({ tipo: 'email', valor, principal });

/**
 * A lista de contatos do formulário como estado puro: cada operação devolve
 * uma lista nova, e a tela só desenha o resultado.
 */
export function testeContatos() {
  let casos = 0;

  [
    ['11988887777', '(11) 98888-7777', 'celular com 11 dígitos'],
    ['1138887777', '(11) 3888-7777', 'fixo com 10 dígitos'],
    ['11', '(11', 'só o DDD, enquanto digita'],
    ['119', '(11) 9', 'abre o parêntese e segue'],
    ['1198888', '(11) 9888-8', 'até dez dígitos usa o formato de fixo'],
    ['119888877779', '(11) 98888-7777', 'descarta o 12º dígito'],
    ['', '', 'vazio continua vazio'],
  ].forEach(([entrada, esperado, descricao]) => {
    afirmarIgual(esperado, formatarTelefone(entrada), `telefone: ${descricao}`);
    casos += 1;
  });

  const um = adicionarContato([], 'telefone');
  afirmarIgual([tel('', true)], um, 'o primeiro contato de um tipo já nasce principal');
  casos += 1;
  const dois = adicionarContato(um, 'telefone');
  afirmarIgual([tel('', true), tel('', false)], dois, 'o segundo do mesmo tipo não é principal');
  casos += 1;
  const tres = adicionarContato(dois, 'email');
  afirmarIgual(email('', true), tres[2], 'o primeiro e-mail é principal mesmo havendo telefones');
  casos += 1;
  const original = [];
  adicionarContato(original, 'telefone');
  afirmarIgual([], original, 'adicionar não altera a lista original');
  casos += 1;

  const cheia = Array.from({ length: LIMITE_POR_TIPO }, (_, indice) => tel(`1198888000${indice}`, indice === 0));
  afirmarIgual(false, podeAdicionar(cheia, 'telefone'), 'com cinco telefones não cabe o sexto');
  casos += 1;
  afirmarIgual(true, podeAdicionar(cheia, 'email'), 'mas ainda cabem e-mails');
  casos += 1;
  afirmarIgual(cheia, adicionarContato(cheia, 'telefone'), 'adicionar além do limite devolve a mesma lista');
  casos += 1;

  const lista = [tel('11988887777', true), tel('1138887777'), email('ana@exemplo.com', true), tel('1140028922')];

  afirmarIgual(
    [tel('11988887777'), tel('1138887777'), email('ana@exemplo.com', true), tel('1140028922', true)],
    marcarPrincipal(lista, 3),
    'marcar principal desmarca os outros do mesmo tipo e não mexe no outro tipo',
  );
  casos += 1;
  afirmarIgual(
    [tel('1138887777', true), email('ana@exemplo.com', true), tel('1140028922')],
    removerContato(lista, 0),
    'remover o principal promove o primeiro que sobrar do mesmo tipo',
  );
  casos += 1;
  afirmarIgual(
    [tel('11988887777', true), email('ana@exemplo.com', true), tel('1140028922')],
    removerContato(lista, 1),
    'remover um que não é principal não muda o principal',
  );
  casos += 1;
  afirmarIgual(
    [tel('11988887777', true), tel('1138887777'), tel('1140028922')],
    removerContato(lista, 2),
    'remover o único e-mail não mexe nos telefones',
  );
  casos += 1;
  afirmarIgual(lista, removerContato(lista, 9), 'índice inexistente não remove nada');
  casos += 1;
  afirmarIgual('1199', alterarValor(lista, 1, '1199')[1].valor, 'alterarValor troca só o valor da linha');
  casos += 1;
  afirmarIgual('1138887777', lista[1].valor, 'sem alterar a lista original');
  casos += 1;

  afirmarIgual(
    [tel('11988887777', true), email('ana@exemplo.com', true)],
    contatosParaEnvio([tel(' ', false), tel('(11) 98888-7777', false), email(' Ana@Exemplo.com ', true), email('')]),
    'o envio descarta linhas em branco, normaliza e garante um principal por tipo',
  );
  casos += 1;
  afirmarIgual(
    [tel('1138887777', true), tel('11988887777')],
    contatosParaEnvio([tel('', true), tel('1138887777'), tel('11988887777')]),
    'se a linha em branco era a principal, a primeira preenchida assume',
  );
  casos += 1;
  afirmarIgual([], contatosParaEnvio([tel(''), email('  ')]), 'só linhas em branco: nenhum contato');
  casos += 1;

  afirmarIgual(tel('1140028922', true), contatoPrincipal(marcarPrincipal(lista, 3), 'telefone'), 'contatoPrincipal acha o principal do tipo');
  casos += 1;
  afirmarIgual(null, contatoPrincipal([tel('11988887777', true)], 'email'), 'e devolve null quando não há contato do tipo');
  casos += 1;
  afirmarIgual(null, contatoPrincipal(undefined, 'telefone'), 'lista ausente (cadastro antigo) também devolve null');
  casos += 1;
  afirmarIgual('(11) 98888-7777', textoDoContato(tel('11988887777')), 'telefone aparece formatado');
  casos += 1;
  afirmarIgual('ana@exemplo.com', textoDoContato(email('ana@exemplo.com')), 'e-mail aparece como é');
  casos += 1;
  afirmarIgual('', textoDoContato(null), 'sem contato, texto vazio');
  casos += 1;

  return casos;
}
