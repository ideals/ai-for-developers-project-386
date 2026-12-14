<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Slot;
use App\Entity\Meeting;
use App\Entity\MeetingType;
use App\Repository\MeetingRepository;
use DateInterval;
use DateTimeImmutable;
use Symfony\Component\Clock\ClockInterface;

final readonly class SlotCalculator
{
    /**
     * Принимает расписание владельца: окно доступности и окно записи.
     */
    public function __construct(
        private ClockInterface $clock,
        private MeetingRepository $meetings,
        private OwnerSchedule $schedule,
    ) {}

    /**
     * Возвращает свободные слоты типа встречи на всё окно записи: слоты идут подряд от начала окна доступности
     * с шагом, равным длительности типа, целиком помещаются в окно и не пересекаются со встречами любых типов.
     *
     * @return list<Slot>
     */
    public function slotsFor(MeetingType $meetingType): array
    {
        return array_map(
            static fn(array $interval): Slot => new Slot($interval[0], $interval[1]),
            $this->freeIntervals($meetingType),
        );
    }

    /**
     * Проверяет, что в это время у типа встречи есть свободный слот.
     */
    public function isFree(MeetingType $meetingType, DateTimeImmutable $start): bool
    {
        return array_any(
            $this->freeIntervals($meetingType),
            static fn(array $interval): bool => $interval[0]->getTimestamp() === $start->getTimestamp(),
        );
    }

    /**
     * Строит границы свободных слотов в часовом поясе владельца.
     *
     * @return list<array{DateTimeImmutable, DateTimeImmutable}>
     */
    private function freeIntervals(MeetingType $meetingType): array
    {
        $step = new DateInterval('PT' . $meetingType->getDurationMinutes() . 'M');
        $now = $this->clock->now();
        $today = $now->setTimezone($this->schedule->timezone)->setTime(0, 0);

        $busy = $this->meetings->findOverlapping(
            $today,
            $today->modify('+' . $this->schedule->bookingWindowDays . ' days'),
        );

        $intervals = [];
        for ($day = 0; $day < $this->schedule->bookingWindowDays; ++$day) {
            $date = $today->modify('+' . $day . ' days');
            $windowEnd = $date->modify($this->schedule->availabilityEnd);

            $start = $date->modify($this->schedule->availabilityStart);
            while (($end = $start->add($step)) <= $windowEnd) {
                if ($start > $now && !$this->overlapsAny($start, $end, $busy)) {
                    $intervals[] = [$start, $end];
                }
                $start = $end;
            }
        }

        return $intervals;
    }

    /**
     * Проверяет, пересекается ли интервал с одной из занятых встреч.
     *
     * @param list<Meeting> $busy
     */
    private function overlapsAny(DateTimeImmutable $start, DateTimeImmutable $end, array $busy): bool
    {
        return array_any(
            $busy,
            static fn(Meeting $meeting): bool => $start < $meeting->getEnd() && $end > $meeting->getStart(),
        );
    }
}
