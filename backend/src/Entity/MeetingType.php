<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MeetingTypeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MeetingTypeRepository::class)]
#[ORM\Table(name: 'meeting_type')]
#[ORM\UniqueConstraint(name: 'uniq_meeting_type_code', columns: ['code'])]
class MeetingType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 40)]
        private string $code,
        #[ORM\Column(length: 100)]
        private string $name,
        #[ORM\Column(length: 500, nullable: true)]
        private ?string $description,
        #[ORM\Column]
        private int $durationMinutes,
    ) {}

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }
}
