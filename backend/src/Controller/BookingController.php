<?php

namespace App\Controller;

use App\Dto\BookingRequest;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Service\BookingManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/bookings', name: 'api_bookings_')]
final class BookingController extends AbstractController
{
    public function __construct(
        private readonly BookingManager $bookingManager,
        private readonly BookingRepository $bookings
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $dto = BookingRequest::fromRequest($request);
        $booking = $this->bookingManager->createBooking($dto, $this->getUserOrThrow());

        return $this->json($booking, JsonResponse::HTTP_CREATED, context: ['groups' => ['booking:read']]);
    }

    #[Route('', name: 'mine', methods: ['GET'])]
    public function mine(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return $this->json(
            $this->bookings->forUser($this->getUserOrThrow()->getId()),
            context: ['groups' => ['booking:read']]
        );
    }

    private function getUserOrThrow(): User
    {
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}

