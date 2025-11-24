<?php

namespace App\Controller\Proprietaire;

use App\Enum\BookingStatus;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/proprietaire/bookings', name: 'api_proprietaire_bookings_')]
final class ProprietaireBookingController extends AbstractController
{
    public function __construct(
        private readonly BookingRepository $bookingRepository,
        private readonly EntityManagerInterface $em,
        private readonly EmailService $emailService
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $status = $request->query->get('status');
        $bookings = $this->bookingRepository->forOwner($user->getId());

        // Filtrer par statut si demandé
        if ($status) {
            $bookings = array_filter($bookings, fn($b) => $b->getStatus()->value === $status);
        }

        return $this->json($bookings, context: ['groups' => ['booking:read']]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $booking = $this->bookingRepository->find($id);
        if (!$booking) {
            return $this->json(['message' => 'Demande non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérifier que le propriétaire est bien le propriétaire de la propriété
        $property = $booking->getUnit()->getProperty();
        if ($property->getOwner() !== $user) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        return $this->json($booking, context: ['groups' => ['booking:read']]);
    }

    #[Route('/{id}/accept', name: 'accept', methods: ['PATCH', 'POST'])]
    public function accept(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $booking = $this->bookingRepository->find($id);
        if (!$booking) {
            return $this->json(['message' => 'Demande non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérifier que le propriétaire est bien le propriétaire de la propriété
        $property = $booking->getUnit()->getProperty();
        if ($property->getOwner() !== $user) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        if ($booking->getStatus() !== BookingStatus::Pending) {
            return $this->json(['message' => 'Cette demande ne peut plus être modifiée'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $booking->setStatus(BookingStatus::Confirmed);
        $this->em->flush();

        // Envoyer un email de confirmation au locataire
        try {
            $tenant = $booking->getTenant();
            $unit = $booking->getUnit();
            $property = $unit->getProperty();
            
            $bookingData = [
                'propertyName' => $property->getName(),
                'unitName' => $unit->getLabel(),
                'startDate' => $booking->getStartDate(),
                'endDate' => $booking->getEndDate(),
                'totalPrice' => $this->calculateTotalPrice($booking, $unit),
            ];
            
            $this->emailService->sendBookingConfirmationEmail($tenant, $bookingData);
        } catch (\Exception $e) {
            // Log l'erreur mais ne pas bloquer l'acceptation
            error_log('Erreur lors de l\'envoi de l\'email de confirmation: ' . $e->getMessage());
        }

        return $this->json([
            'message' => 'Demande acceptée avec succès',
            'booking' => $booking
        ], context: ['groups' => ['booking:read']]);
    }

    private function calculateTotalPrice($booking, $unit): float
    {
        $startDate = $booking->getStartDate();
        $endDate = $booking->getEndDate();
        
        // Calculer le nombre de mois
        $diff = $startDate->diff($endDate);
        $months = $diff->y * 12 + $diff->m + ($diff->d > 0 ? 1 : 0);
        if ($months === 0) {
            $months = 1; // Minimum 1 mois
        }
        
        return $unit->getMonthlyRent() * $months;
    }

    #[Route('/{id}/reject', name: 'reject', methods: ['PATCH', 'POST'])]
    public function reject(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $booking = $this->bookingRepository->find($id);
        if (!$booking) {
            return $this->json(['message' => 'Demande non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérifier que le propriétaire est bien le propriétaire de la propriété
        $property = $booking->getUnit()->getProperty();
        if ($property->getOwner() !== $user) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        if ($booking->getStatus() !== BookingStatus::Pending) {
            return $this->json(['message' => 'Cette demande ne peut plus être modifiée'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $booking->setStatus(BookingStatus::Cancelled);
        $this->em->flush();

        return $this->json([
            'message' => 'Demande refusée',
            'booking' => $booking
        ], context: ['groups' => ['booking:read']]);
    }
}

