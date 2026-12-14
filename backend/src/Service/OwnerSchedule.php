<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeZone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class OwnerSchedule
{
    public DateTimeZone $timezone;

    /**
     * Собирает расписание владельца из параметров приложения: часовой пояс, окно доступности и окно записи.
     */
    public function __construct(
        #[Autowire(param: 'app.owner_timezone')]
        string $timezone,
        #[Autowire(param: 'app.availability_start')]
        public string $availabilityStart,
        #[Autowire(param: 'app.availability_end')]
        public string $availabilityEnd,
        #[Autowire(param: 'app.booking_window_days')]
        public int $bookingWindowDays,
    ) {
        $this->timezone = new DateTimeZone($timezone);
    }
}
