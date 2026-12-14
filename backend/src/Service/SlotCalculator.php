<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Slot;
use App\Entity\MeetingType;
use DateInterval;
use DateTimeZone;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class SlotCalculator
{
    private DateTimeZone $timezone;

    /**
     * Принимает окно доступности владельца и длину окна записи из параметров приложения.
     */
    public function __construct(
        private ClockInterface $clock,
        #[Autowire(param: 'app.owner_timezone')]
        string $ownerTimezone,
        #[Autowire(param: 'app.availability_start')]
        private string $availabilityStart,
        #[Autowire(param: 'app.availability_end')]
        private string $availabilityEnd,
        #[Autowire(param: 'app.booking_window_days')]
        private int $bookingWindowDays,
    ) {
        $this->timezone = new DateTimeZone($ownerTimezone);
    }

    /**
     * Возвращает слоты типа встречи на всё окно записи: слоты идут подряд от начала окна доступности
     * с шагом, равным длительности типа, и целиком помещаются в окно.
     *
     * @return list<Slot>
     */
    public function slotsFor(MeetingType $meetingType): array
    {
        $step = new DateInterval('PT' . $meetingType->getDurationMinutes() . 'M');
        $now = $this->clock->now();
        $today = $now->setTimezone($this->timezone)->setTime(0, 0);

        $slots = [];
        for ($day = 0; $day < $this->bookingWindowDays; ++$day) {
            $date = $today->modify('+' . $day . ' days');
            $windowEnd = $date->modify($this->availabilityEnd);

            $start = $date->modify($this->availabilityStart);
            while (($end = $start->add($step)) <= $windowEnd) {
                if ($start > $now) {
                    $slots[] = new Slot($start, $end);
                }
                $start = $end;
            }
        }

        return $slots;
    }
}
