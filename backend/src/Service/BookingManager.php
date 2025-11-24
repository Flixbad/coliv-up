<?php

namespace App\Service;

use App\Dto\BookingRequest;
use App\Entity\Booking;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\UnitRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;

final class BookingManager
{
    public function __construct(
        private readonly BookingRepository $bookingRepository,
        private readonly UnitRepository $units,
        private readonly EntityManagerInterface $em,
        private readonly EmailService $emailService,
    ) {
    }

    public function createBooking(BookingRequest $request, User $tenant): Booking
    {
        $unit = $this->units->find($request->unitId);

        if (!$unit) {
            throw new \InvalidArgumentException('Unit not found.');
        }

        // Vérifier que l'unité est disponible (statut)
        if ($unit->getStatus() !== 'available') {
            throw new \DomainException('Cette unité n\'est pas disponible pour le moment.');
        }

        // Vérifier les chevauchements uniquement pour les réservations confirmées
        // Les demandes en attente peuvent être créées même s'il y a des chevauchements
        // Le propriétaire décidera si la demande peut être acceptée
        // On permet la création de demandes même si l'unité est occupée par une réservation confirmée
        // car le propriétaire peut vouloir gérer plusieurs demandes et choisir la meilleure

        $booking = Booking::create(
            $tenant,
            $unit,
            $request->startDate,
            $request->endDate,
            $request->occupants,
            $request->notes
        );
        // Le statut est déjà Pending par défaut dans l'entité

        $this->em->persist($booking);
        $this->em->flush();

        // Envoyer un email de confirmation de demande de réservation
        try {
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
            // Log l'erreur mais ne pas bloquer la création de la réservation
            error_log('Erreur lors de l\'envoi de l\'email de réservation: ' . $e->getMessage());
        }

        return $booking;
    }

    private function calculateTotalPrice(Booking $booking, $unit): float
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
}

