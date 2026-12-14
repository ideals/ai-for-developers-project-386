<?php

declare(strict_types=1);

namespace App\Dto;

use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateMeetingRequest
{
    /**
     * Хранит данные формы записи: начало слота и контакты гостя.
     */
    public function __construct(
        public DateTimeImmutable $start,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public string $name,
        #[Assert\Email]
        #[Assert\Length(max: 255)]
        public string $email,
    ) {}
}
