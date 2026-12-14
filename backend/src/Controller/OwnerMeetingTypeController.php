<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateMeetingTypeRequest;
use App\Dto\MeetingTypeResponse;
use App\Entity\MeetingType;
use App\Repository\MeetingTypeRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class OwnerMeetingTypeController extends AbstractController
{
    #[Route('/api/owner/meeting-types', name: 'api_owner_meeting_type_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload]
        CreateMeetingTypeRequest $request,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $meetingType = new MeetingType(
            $request->code,
            $request->name,
            $request->description,
            $request->durationMinutes,
        );
        $entityManager->persist($meetingType);

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['error' => 'code_taken'], Response::HTTP_CONFLICT);
        }

        return $this->json(MeetingTypeResponse::fromEntity($meetingType), Response::HTTP_CREATED);
    }

    #[Route('/api/owner/meeting-types', name: 'api_owner_meeting_type_list', methods: ['GET'])]
    public function list(MeetingTypeRepository $repository): JsonResponse
    {
        return $this->json(array_map(
            MeetingTypeResponse::fromEntity(...),
            $repository->findBy([], ['id' => 'ASC']),
        ));
    }
}
