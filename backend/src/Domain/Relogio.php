<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * De onde vem "hoje". Idade, data futura e aniversariantes do mês dependem
 * do dia corrente; quem precisa dele recebe um Relogio em vez de chamar
 * date(), para que os testes possam fixar a data.
 */
interface Relogio
{
    /** O dia corrente, à meia-noite. */
    public function hoje(): DateTimeImmutable;
}
