<?php

namespace App\Controller;

use App\Entity\SearchHistory;
use App\Entity\User;
use App\Repository\SearchHistoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/search-history', name: 'api_search_history_')]
final class SearchHistoryController extends AbstractController
{
    public function __construct(
        private readonly SearchHistoryRepository $searchHistoryRepository,
        private readonly EntityManagerInterface $em
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $history = $this->searchHistoryRepository->findByUser($user, 20);
        
        $data = [];
        foreach ($history as $search) {
            $data[] = [
                'id' => $search->getId(),
                'city' => $search->getCity(),
                'country' => $search->getCountry(),
                'minPrice' => $search->getMinPrice(),
                'maxPrice' => $search->getMaxPrice(),
                'minBedrooms' => $search->getMinBedrooms(),
                'minFloorArea' => $search->getMinFloorArea(),
                'amenities' => $search->getAmenities(),
                'createdAt' => $search->getCreatedAt()?->format('c'),
            ];
        }

        return $this->json($data, context: ['groups' => ['search_history:read']]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $payload = $request->toArray();

        $searchHistory = new SearchHistory();
        $searchHistory->setUser($user);
        $searchHistory->setCity($payload['city'] ?? null);
        $searchHistory->setCountry($payload['country'] ?? null);
        $searchHistory->setMinPrice(isset($payload['minPrice']) ? (float) $payload['minPrice'] : null);
        $searchHistory->setMaxPrice(isset($payload['maxPrice']) ? (float) $payload['maxPrice'] : null);
        $searchHistory->setMinBedrooms(isset($payload['minBedrooms']) ? (int) $payload['minBedrooms'] : null);
        $searchHistory->setMinFloorArea(isset($payload['minFloorArea']) ? (float) $payload['minFloorArea'] : null);
        $searchHistory->setAmenities($payload['amenities'] ?? null);

        $this->em->persist($searchHistory);
        $this->em->flush();

        return $this->json([
            'id' => $searchHistory->getId(),
            'message' => 'Recherche enregistrée'
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $searchHistory = $this->searchHistoryRepository->find($id);
        
        if (!$searchHistory || $searchHistory->getUser() !== $user) {
            return $this->json(['message' => 'Recherche non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($searchHistory);
        $this->em->flush();

        return $this->json(['message' => 'Recherche supprimée']);
    }
}

