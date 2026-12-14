<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateMeetingRequest;
use App\Dto\MeetingResponse;
use App\Entity\Meeting;
use App\Repository\MeetingTypeRepository;
use App\Service\MeetingBooker;
use App\Service\OwnerSchedule;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MeetingController extends AbstractController
{
    /**
     * Записывает гостя на слот выбранного типа встречи. Если слот занят или не существует, отвечает 409.
     */
    #[Route('/api/meeting-types/{code}/meetings', name: 'api_meeting_create', methods: ['POST'])]
    public function create(
        string $code,
        #[MapRequestPayload]
        CreateMeetingRequest $request,
        MeetingTypeRepository $meetingTypes,
        MeetingBooker $booker,
        OwnerSchedule $schedule,
    ): JsonResponse {
        $meetingType = $meetingTypes->findOneBy(['code' => $code]) ?? throw new NotFoundHttpException(
            'Тип встречи не найден.',
        );

        $meeting = $booker->book($meetingType, $request);
        if (!$meeting instanceof Meeting) {
            return $this->json(['error' => 'slot_taken'], Response::HTTP_CONFLICT);
        }

        return $this->json(MeetingResponse::fromEntity($meeting, $schedule->timezone), Response::HTTP_CREATED);
    }
}
