/**
 * Categorias de uma pessoa: os mesmos valores, na mesma ordem, de
 * backend/src/Domain/Categoria.php. O valor vai para a API; rótulo e plural
 * são só para a tela.
 */
export const CATEGORIAS = Object.freeze([
  Object.freeze({ valor: 'cliente', rotulo: 'Cliente', plural: 'Clientes' }),
  Object.freeze({ valor: 'fornecedor', rotulo: 'Fornecedor', plural: 'Fornecedores' }),
  Object.freeze({ valor: 'funcionario', rotulo: 'Funcionário', plural: 'Funcionários' }),
]);

export function rotuloDaCategoria(valor) {
  return CATEGORIAS.find((categoria) => categoria.valor === valor)?.rotulo ?? String(valor);
}
