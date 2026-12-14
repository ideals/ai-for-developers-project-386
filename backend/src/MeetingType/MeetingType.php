<?php

declare(strict_types=1);

namespace App\MeetingType;

final readonly class MeetingType
{
    public function __construct(
        public string $code,
        public string $title,
        public string $description,
        public int $durationMinutes,
    ) {}
}
