/**
 * Fachada da apresentação: ponto de import único usado por app.js,
 * delegando cada responsabilidade ao seu próprio módulo.
 *
 * - ui/navegacao.js  → qual tela está visível
 * - ui/painel.js     → números do painel
 * - ui/formulario.js → campos, erros de validação e eventos
 * - ui/tabela.js     → listagem, estado de carregamento e ações
 * - ui/filtro.js     → filtro por categoria da lista
 * - ui/mensagens.js  → mensagens de feedback
 */
export * from './ui/navegacao.js';
export * from './ui/painel.js';
export * from './ui/formulario.js';
export * from './ui/tabela.js';
export * from './ui/filtro.js';
export * from './ui/mensagens.js';
