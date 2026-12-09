/**
 * Endereço da API.
 * Frontend e backend são aplicações separadas (portas diferentes),
 * por isso o endereço completo é declarado em um lugar só.
 *
 * O host é o mesmo em que o site foi aberto: quem entra por 127.0.0.1 chama
 * a API por 127.0.0.1, quem entra por localhost chama por localhost. Misturar
 * os dois pode travar no Windows, onde localhost tenta IPv6 primeiro.
 */
const PORTA_DA_API = 8081;

export function enderecoDaApi(hostname) {
  return `http://${hostname || '127.0.0.1'}:${PORTA_DA_API}`;
}

export const API_BASE_URL = enderecoDaApi(globalThis.location?.hostname);
