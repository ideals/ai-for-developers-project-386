<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\MeetingType;

final readonly class MeetingTypeResponse
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
        public int $durationMinutes,
    ) {}

    public static function fromEntity(MeetingType $meetingType): self
    {
        return new self(
            $meetingType->getCode(),
            $meetingType->getName(),
            $meetingType->getDescription(),
            $meetingType->getDurationMinutes(),
        );
    }
}
