<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Meeting;
use DateTimeInterface;
use DateTimeZone;

final readonly class MeetingResponse
{
    /**
     * Хранит данные встречи для ответа API, время приведено к часовому поясу владельца.
     */
    public function __construct(
        public MeetingTypeSummary $meetingType,
        public string $start,
        public string $end,
        public string $name,
        public string $email,
    ) {}

    /**
     * Собирает ответ из сущности, переводя время в указанный часовой пояс.
     */
    public static function fromEntity(Meeting $meeting, DateTimeZone $timezone): self
    {
        return new self(
            new MeetingTypeSummary($meeting->getMeetingType()->getCode(), $meeting->getMeetingType()->getName()),
            $meeting->getStart()->setTimezone($timezone)->format(DateTimeInterface::ATOM),
            $meeting->getEnd()->setTimezone($timezone)->format(DateTimeInterface::ATOM),
            $meeting->getGuestName(),
            $meeting->getGuestEmail(),
        );
    }
}
