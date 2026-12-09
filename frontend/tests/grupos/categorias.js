import { CATEGORIAS, rotuloDaCategoria } from '../../public/js/categorias.js';
import { afirmarIgual } from '../assertivas.js';

/** Categorias no navegador: mesmos valores e mesma ordem da API. */
export function testeCategorias() {
  afirmarIgual(
    ['cliente', 'fornecedor', 'funcionario'],
    CATEGORIAS.map((categoria) => categoria.valor),
    'os três valores, na ordem da API',
  );
  afirmarIgual(
    ['Clientes', 'Fornecedores', 'Funcionários'],
    CATEGORIAS.map((categoria) => categoria.plural),
    'com o plural usado no filtro e no painel',
  );
  afirmarIgual('Funcionário', rotuloDaCategoria('funcionario'), 'rótulo com acento para a etiqueta');
  afirmarIgual('socio', rotuloDaCategoria('socio'), 'valor desconhecido aparece como veio, sem quebrar a lista');

  return 4;
}
