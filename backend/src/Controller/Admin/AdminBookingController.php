<?php

namespace App\Controller\Admin;

use App\Enum\BookingStatus;
use App\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/admin/bookings', name: 'api_admin_bookings_')]
final class AdminBookingController extends AbstractController
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $status = $request->query->get('status');
        $allBookings = $this->bookings->findAll();

        if ($status) {
            $allBookings = array_filter($allBookings, fn($b) => $b->getStatus()->value === $status);
        }

        return $this->json($allBookings, context: ['groups' => ['booking:read']]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $booking = $this->bookings->find($id);
        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json($booking, context: ['groups' => ['booking:read']]);
    }

    #[Route('/{id}/status', name: 'update_status', methods: ['PATCH'])]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $booking = $this->bookings->find($id);
        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();
        if (!isset($data['status'])) {
            return $this->json(['message' => 'status is required'], JsonResponse::HTTP_BAD_REQUEST);
        }

        try {
            $newStatus = BookingStatus::from($data['status']);
            $booking->setStatus($newStatus);
        } catch (\ValueError $e) {
            return $this->json(['message' => 'Invalid status'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json($booking, context: ['groups' => ['booking:read']]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $booking = $this->bookings->find($id);
        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($booking);
        $this->em->flush();

        return $this->json(['message' => 'Booking deleted'], JsonResponse::HTTP_NO_CONTENT);
    }
}

