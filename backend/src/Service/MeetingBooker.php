<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\CreateMeetingRequest;
use App\Entity\Meeting;
use App\Entity\MeetingType;
use Doctrine\ORM\EntityManagerInterface;

final readonly class MeetingBooker
{
    /**
     * Принимает калькулятор слотов для проверки времени и менеджер сущностей для сохранения встречи.
     */
    public function __construct(
        private SlotCalculator $slotCalculator,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * Записывает гостя на слот типа встречи. Возвращает null, если слот уже занят или не существует.
     */
    public function book(MeetingType $meetingType, CreateMeetingRequest $request): ?Meeting
    {
        if (!$this->slotCalculator->isFree($meetingType, $request->start)) {
            return null;
        }

        $meeting = new Meeting(
            $meetingType,
            $request->start,
            $request->start->modify('+' . $meetingType->getDurationMinutes() . ' minutes'),
            trim($request->name),
            strtolower($request->email),
        );
        $this->entityManager->persist($meeting);
        $this->entityManager->flush();

        return $meeting;
    }
}
