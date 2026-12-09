import { enderecoDaApi } from '../../public/js/config.js';
import { afirmarIgual } from '../assertivas.js';

/**
 * A API é procurada no mesmo host em que o site foi aberto. No Windows,
 * abrir o site por 127.0.0.1 e chamar a API por localhost pode travar
 * (o navegador tenta IPv6 primeiro), então os dois precisam combinar.
 */
export function testeConfig() {
  afirmarIgual('http://127.0.0.1:8081', enderecoDaApi('127.0.0.1'), 'site em 127.0.0.1 chama a API em 127.0.0.1');
  afirmarIgual('http://localhost:8081', enderecoDaApi('localhost'), 'site em localhost chama a API em localhost');
  afirmarIgual('http://127.0.0.1:8081', enderecoDaApi(''), 'sem host (arquivo aberto direto) usa 127.0.0.1');
  afirmarIgual('http://127.0.0.1:8081', enderecoDaApi(undefined), 'fora do navegador (testes) usa 127.0.0.1');

  return 4;
}
