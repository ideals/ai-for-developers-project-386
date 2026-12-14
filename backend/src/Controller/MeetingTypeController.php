<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\MeetingTypeResponse;
use App\Repository\MeetingTypeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MeetingTypeController extends AbstractController
{
    #[Route('/api/meeting-types', name: 'api_meeting_type_list', methods: ['GET'])]
    public function list(MeetingTypeRepository $repository): JsonResponse
    {
        return $this->json(array_map(
            MeetingTypeResponse::fromEntity(...),
            $repository->findBy([], ['id' => 'ASC']),
        ));
    }

    #[Route('/api/meeting-types/{code}', name: 'api_meeting_type_show', methods: ['GET'])]
    public function show(string $code, MeetingTypeRepository $repository): JsonResponse
    {
        $meetingType = $repository->findOneBy(['code' => $code]) ?? throw new NotFoundHttpException(
            'Тип встречи не найден.',
        );

        return $this->json(MeetingTypeResponse::fromEntity($meetingType));
    }
}
