<?php

declare(strict_types=1);

namespace App\Entity;

use App\Doctrine\UtcDateTimeImmutableType;
use App\Repository\MeetingRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MeetingRepository::class)]
#[ORM\Table(name: 'meeting')]
class Meeting
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Создаёт встречу: занятый слот типа встречи с данными гостя.
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private MeetingType $meetingType,
        #[ORM\Column(type: UtcDateTimeImmutableType::NAME)]
        private DateTimeImmutable $start,
        #[ORM\Column(name: '`end`', type: UtcDateTimeImmutableType::NAME)]
        private DateTimeImmutable $end,
        #[ORM\Column(length: 100)]
        private string $guestName,
        #[ORM\Column(length: 255)]
        private string $guestEmail,
    ) {}

    /**
     * Возвращает идентификатор встречи, пока встреча не сохранена, он равен null.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Возвращает тип встречи, на который записан гость.
     */
    public function getMeetingType(): MeetingType
    {
        return $this->meetingType;
    }

    /**
     * Возвращает начало встречи в UTC.
     */
    public function getStart(): DateTimeImmutable
    {
        return $this->start;
    }

    /**
     * Возвращает окончание встречи в UTC.
     */
    public function getEnd(): DateTimeImmutable
    {
        return $this->end;
    }

    /**
     * Возвращает имя гостя.
     */
    public function getGuestName(): string
    {
        return $this->guestName;
    }

    /**
     * Возвращает email гостя в нижнем регистре.
     */
    public function getGuestEmail(): string
    {
        return $this->guestEmail;
    }
}
