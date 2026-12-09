<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\Relogio;

/**
 * Relógio parado numa data: idade, "não pode ser no futuro" e aniversariantes
 * do mês dependem de "hoje", e um teste que depende do dia em que roda quebra
 * sozinho na virada do mês.
 */
final class RelogioFixo implements Relogio
{
    private readonly DateTimeImmutable $hoje;

    public function __construct(string $data)
    {
        $this->hoje = new DateTimeImmutable($data . ' 00:00:00');
    }

    public function hoje(): DateTimeImmutable
    {
        return $this->hoje;
    }
}
