<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

/**
 * O relógio de verdade. O dia é o de São Paulo: o container roda em UTC, e
 * às 22h de Brasília já seria "amanhã" para quem faz aniversário.
 */
final class RelogioDoSistema implements Relogio
{
    private const FUSO = 'America/Sao_Paulo';

    /**
     * @param DateTimeImmutable|null $agora instante a usar no lugar do atual (para teste)
     */
    public function __construct(private readonly ?DateTimeImmutable $agora = null)
    {
    }

    public function hoje(): DateTimeImmutable
    {
        $fuso = new DateTimeZone(self::FUSO);
        $agora = ($this->agora ?? new DateTimeImmutable('now'))->setTimezone($fuso);

        // Sem fuso no resultado: só o dia interessa a quem compara datas.
        return new DateTimeImmutable($agora->format('Y-m-d') . ' 00:00:00');
    }
}
