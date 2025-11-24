<?php

namespace App\Controller;

use App\Repository\PropertyRepository;
use App\Service\FileUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/properties', name: 'api_properties_')]
final class PropertyController extends AbstractController
{
    public function __construct(
        private readonly PropertyRepository $properties,
        private readonly FileUploadService $fileUploadService,
        private readonly EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $city = $request->query->get('city');
        $country = $request->query->get('country');

        $properties = $this->properties->search($city, $country);
        
        // Enrichir avec les informations de disponibilité
        $data = [];
        foreach ($properties as $property) {
            $unitsData = [];
            foreach ($property->getUnits() as $unit) {
                $unitsData[] = [
                    'id' => $unit->getId(),
                    'label' => $unit->getLabel(),
                    'floorArea' => $unit->getFloorArea(),
                    'bedrooms' => $unit->getBedrooms(),
                    'bathrooms' => $unit->getBathrooms(),
                    'monthlyRent' => $unit->getMonthlyRent(),
                    'status' => $unit->getStatus(),
                    'photos' => $unit->getPhotos(),
                ];
            }
            
            // Convertir les chemins de photos en URLs complètes
            $baseUrl = $request->getSchemeAndHttpHost();
            $photosUrls = array_map(function($photo) use ($baseUrl) {
                // Si c'est déjà une URL complète, on la garde
                if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                    return $photo;
                }
                // Sinon, on construit l'URL depuis le chemin relatif
                return $baseUrl . $this->fileUploadService->getPublicUrl($photo);
            }, $property->getPhotos());
            
            // Convertir les photos des unités aussi
            foreach ($unitsData as &$unitData) {
                if (isset($unitData['photos']) && is_array($unitData['photos'])) {
                    $unitData['photos'] = array_map(function($photo) use ($baseUrl) {
                        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                            return $photo;
                        }
                        return $baseUrl . $this->fileUploadService->getPublicUrl($photo);
                    }, $unitData['photos']);
                }
            }
            
            $propertyData = [
                'id' => $property->getId(),
                'name' => $property->getName(),
                'slug' => $property->getSlug(),
                'description' => $property->getDescription(),
                'address' => $property->getAddress(),
                'city' => $property->getCity(),
                'country' => $property->getCountry(),
                'latitude' => $property->getLatitude(),
                'longitude' => $property->getLongitude(),
                'maxOccupancy' => $property->getMaxOccupancy(),
                'amenities' => $property->getAmenities(),
                'photos' => $photosUrls,
                'units' => $unitsData,
                'availableUnitsCount' => $property->getAvailableUnitsCount(),
                'totalCapacity' => $property->getTotalCapacity(),
                'isAvailable' => $property->isAvailable(),
                'averageRating' => $property->getAverageRating(),
                'totalReviews' => $property->getReviewsCount(),
            ];
            $data[] = $propertyData;
        }

        return $this->json($data);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id, Request $request): JsonResponse
    {
        $property = $this->properties->find($id);

        if (!$property) {
            return $this->json(['message' => 'Property not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Construire les données des unités
        $unitsData = [];
        foreach ($property->getUnits() as $unit) {
            $unitsData[] = [
                'id' => $unit->getId(),
                'label' => $unit->getLabel(),
                'floorArea' => $unit->getFloorArea(),
                'bedrooms' => $unit->getBedrooms(),
                'bathrooms' => $unit->getBathrooms(),
                'monthlyRent' => $unit->getMonthlyRent(),
                'status' => $unit->getStatus(),
                'photos' => $unit->getPhotos(),
            ];
        }
        
        // Convertir les chemins de photos en URLs complètes
        $baseUrl = $request->getSchemeAndHttpHost();
        $photosUrls = array_map(function($photo) use ($baseUrl) {
            // Si c'est déjà une URL complète, on la garde
            if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                return $photo;
            }
            // Sinon, on construit l'URL depuis le chemin relatif
            return $baseUrl . $this->fileUploadService->getPublicUrl($photo);
        }, $property->getPhotos());
        
        // Convertir les photos des unités aussi
        foreach ($unitsData as &$unitData) {
            if (isset($unitData['photos']) && is_array($unitData['photos'])) {
                $unitData['photos'] = array_map(function($photo) use ($baseUrl) {
                    if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                        return $photo;
                    }
                    return $baseUrl . $this->fileUploadService->getPublicUrl($photo);
                }, $unitData['photos']);
            }
        }
        
        $owner = $property->getOwner();
        $propertyData = [
            'id' => $property->getId(),
            'name' => $property->getName(),
            'slug' => $property->getSlug(),
            'description' => $property->getDescription(),
            'address' => $property->getAddress(),
            'city' => $property->getCity(),
            'country' => $property->getCountry(),
            'latitude' => $property->getLatitude(),
            'longitude' => $property->getLongitude(),
            'maxOccupancy' => $property->getMaxOccupancy(),
            'amenities' => $property->getAmenities(),
            'photos' => $photosUrls,
            'units' => $unitsData,
            'availableUnitsCount' => $property->getAvailableUnitsCount(),
            'totalCapacity' => $property->getTotalCapacity(),
            'isAvailable' => $property->isAvailable(),
            'averageRating' => $property->getAverageRating(),
            'totalReviews' => $property->getReviewsCount(),
            'owner' => $owner ? [
                'id' => $owner->getId(),
                'firstName' => $owner->getFirstName(),
                'lastName' => $owner->getLastName(),
                'email' => $owner->getEmail(),
                'photo' => $owner->getPhoto(),
            ] : null,
        ];

        return $this->json($propertyData);
    }

    #[Route('/units/{unitId}/bookings', name: 'unit_bookings', methods: ['GET'])]
    public function unitBookings(int $unitId, Request $request): JsonResponse
    {
        $unit = $this->em->getRepository(\App\Entity\Unit::class)->find($unitId);
        
        if (!$unit) {
            return $this->json(['message' => 'Unit not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $bookings = $this->em->getRepository(\App\Entity\Booking::class)->forUnit($unitId);
        
        $data = [];
        foreach ($bookings as $booking) {
            $data[] = [
                'id' => $booking->getId(),
                'startDate' => $booking->getStartDate()->format('Y-m-d'),
                'endDate' => $booking->getEndDate()->format('Y-m-d'),
                'status' => $booking->getStatus()->value,
                'occupants' => $booking->getOccupants(),
                'unit' => [
                    'id' => $booking->getUnit()->getId(),
                    'label' => $booking->getUnit()->getLabel(),
                ],
            ];
        }

        return $this->json($data);
    }
}

