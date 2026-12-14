<?php

declare(strict_types=1);

namespace App\Dto;

use DateTimeImmutable;
use DateTimeInterface;

final readonly class Slot
{
    public string $start;

    public string $end;

    /**
     * Хранит границы слота строками ISO 8601 со смещением часового пояса владельца.
     */
    public function __construct(DateTimeImmutable $start, DateTimeImmutable $end)
    {
        $this->start = $start->format(DateTimeInterface::ATOM);
        $this->end = $end->format(DateTimeInterface::ATOM);
    }
}
