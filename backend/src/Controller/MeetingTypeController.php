<?php

declare(strict_types=1);

namespace App\Controller;

use App\MeetingType\MeetingTypeCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class MeetingTypeController extends AbstractController
{
    #[Route('/api/meeting-types', name: 'api_meeting_types', methods: ['GET'])]
    public function index(MeetingTypeCatalog $catalog): JsonResponse
    {
        return $this->json($catalog->all());
    }
}
