<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class MeetingTypeSummary
{
    /**
     * Хранит краткие данные типа встречи для вложения в ответ о встрече.
     */
    public function __construct(
        public string $code,
        public string $name,
    ) {}
}
