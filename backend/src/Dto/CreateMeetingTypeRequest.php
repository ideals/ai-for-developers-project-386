<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateMeetingTypeRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Regex('/^[a-z0-9-]{1,40}$/D')]
        public string $code,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public string $name,
        #[Assert\Length(max: 500)]
        public ?string $description,
        #[Assert\Range(min: 5, max: 540)]
        public int $durationMinutes,
    ) {}
}
