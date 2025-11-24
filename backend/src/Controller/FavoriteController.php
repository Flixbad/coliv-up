<?php

namespace App\Controller;

use App\Entity\Favorite;
use App\Entity\Property;
use App\Entity\User;
use App\Repository\FavoriteRepository;
use App\Repository\PropertyRepository;
use App\Service\FileUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/favorites', name: 'api_favorites_')]
final class FavoriteController extends AbstractController
{
    public function __construct(
        private readonly FavoriteRepository $favoriteRepository,
        private readonly PropertyRepository $propertyRepository,
        private readonly EntityManagerInterface $em,
        private readonly FileUploadService $fileUploadService
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $favorites = $this->favoriteRepository->findByUser($user);
        
        $baseUrl = $request->getSchemeAndHttpHost();
        $data = [];
        
        foreach ($favorites as $favorite) {
            $property = $favorite->getProperty();
            if (!$property) {
                continue;
            }

            // Construire les données de la propriété avec les photos
            $photosUrls = array_map(function($photo) use ($baseUrl) {
                if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                    return $photo;
                }
                return $baseUrl . $this->fileUploadService->getPublicUrl($photo);
            }, $property->getPhotos());

            $unitsData = [];
            foreach ($property->getUnits() as $unit) {
                $unitPhotos = array_map(function($photo) use ($baseUrl) {
                    if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                        return $photo;
                    }
                    return $baseUrl . $this->fileUploadService->getPublicUrl($photo);
                }, $unit->getPhotos());

                $unitsData[] = [
                    'id' => $unit->getId(),
                    'label' => $unit->getLabel(),
                    'floorArea' => $unit->getFloorArea(),
                    'bedrooms' => $unit->getBedrooms(),
                    'bathrooms' => $unit->getBathrooms(),
                    'monthlyRent' => $unit->getMonthlyRent(),
                    'status' => $unit->getStatus(),
                    'photos' => $unitPhotos,
                ];
            }

            $data[] = [
                'id' => $favorite->getId(),
                'property' => [
                    'id' => $property->getId(),
                    'name' => $property->getName(),
                    'slug' => $property->getSlug(),
                    'description' => $property->getDescription(),
                    'address' => $property->getAddress(),
                    'city' => $property->getCity(),
                    'country' => $property->getCountry(),
                    'photos' => $photosUrls,
                    'units' => $unitsData,
                    'availableUnitsCount' => $property->getAvailableUnitsCount(),
                    'isAvailable' => $property->isAvailable(),
                ],
                'createdAt' => $favorite->getCreatedAt()?->format('c'),
            ];
        }

        return $this->json($data, context: ['groups' => ['favorite:read']]);
    }

    #[Route('/{propertyId}', name: 'toggle', methods: ['POST', 'DELETE'])]
    public function toggle(int $propertyId, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $property = $this->propertyRepository->find($propertyId);
        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $favorite = $this->favoriteRepository->findOneByUserAndProperty($user, $propertyId);

        if ($favorite) {
            // Supprimer le favori
            $this->em->remove($favorite);
            $this->em->flush();
            return $this->json(['message' => 'Favori supprimé', 'isFavorite' => false]);
        } else {
            // Ajouter le favori
            $favorite = new Favorite();
            $favorite->setUser($user);
            $favorite->setProperty($property);
            $this->em->persist($favorite);
            $this->em->flush();
            return $this->json(['message' => 'Favori ajouté', 'isFavorite' => true]);
        }
    }

    #[Route('/check/{propertyId}', name: 'check', methods: ['GET'])]
    public function check(int $propertyId, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['isFavorite' => false]);
        }

        $favorite = $this->favoriteRepository->findOneByUserAndProperty($user, $propertyId);
        return $this->json(['isFavorite' => $favorite !== null]);
    }
}

