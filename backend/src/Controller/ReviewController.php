<?php

namespace App\Controller;

use App\Entity\Property;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\PropertyRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/reviews', name: 'api_reviews_')]
final class ReviewController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReviewRepository $reviewRepository,
        private readonly PropertyRepository $propertyRepository,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('/property/{propertyId}', name: 'list', methods: ['GET'])]
    public function list(int $propertyId): JsonResponse
    {
        $property = $this->propertyRepository->find($propertyId);
        
        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Récupérer uniquement les avis approuvés
        $reviews = $this->reviewRepository->findBy(
            ['property' => $property, 'approved' => true],
            ['createdAt' => 'DESC']
        );

        $data = [];
        foreach ($reviews as $review) {
            $data[] = $this->serializeReview($review);
        }

        return $this->json([
            'reviews' => $data,
            'averageRating' => $property->getAverageRating(),
            'totalReviews' => $property->getReviewsCount()
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $payload = $request->toArray();
        $propertyId = $payload['propertyId'] ?? null;
        $rating = $payload['rating'] ?? null;
        $cleanlinessRating = $payload['cleanlinessRating'] ?? null;
        $locationRating = $payload['locationRating'] ?? null;
        $valueRating = $payload['valueRating'] ?? null;
        $comment = trim($payload['comment'] ?? '');
        $photos = $payload['photos'] ?? null;

        if (!$propertyId) {
            return $this->json(['message' => 'ID de propriété requis'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $property = $this->propertyRepository->find($propertyId);
        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérifier si l'utilisateur a déjà laissé un avis pour cette propriété
        $existingReview = $this->reviewRepository->findOneBy([
            'property' => $property,
            'tenant' => $user
        ]);

        if ($existingReview) {
            return $this->json(['message' => 'Vous avez déjà laissé un avis pour cette propriété'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validation des notes (0-5)
        if ($rating === null || $rating < 0 || $rating > 5) {
            return $this->json(['message' => 'La note globale doit être entre 0 et 5'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($cleanlinessRating === null || $cleanlinessRating < 0 || $cleanlinessRating > 5) {
            return $this->json(['message' => 'La note de propreté doit être entre 0 et 5'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($locationRating === null || $locationRating < 0 || $locationRating > 5) {
            return $this->json(['message' => 'La note d\'emplacement doit être entre 0 et 5'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($valueRating === null || $valueRating < 0 || $valueRating > 5) {
            return $this->json(['message' => 'La note de rapport qualité/prix doit être entre 0 et 5'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (empty($comment)) {
            return $this->json(['message' => 'Le commentaire est requis'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $review = new Review();
        $review
            ->setProperty($property)
            ->setTenant($user)
            ->setRating(number_format((float)$rating, 2, '.', ''))
            ->setCleanlinessRating(number_format((float)$cleanlinessRating, 2, '.', ''))
            ->setLocationRating(number_format((float)$locationRating, 2, '.', ''))
            ->setValueRating(number_format((float)$valueRating, 2, '.', ''))
            ->setComment($comment)
            ->setPhotos($photos)
            ->setApproved(false); // Nécessite modération par défaut

        $errors = $this->validator->validate($review);
        if (count($errors) > 0) {
            return $this->json(['message' => 'Données invalides', 'errors' => (string)$errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->persist($review);
        $this->em->flush();

        return $this->json([
            'message' => 'Avis créé avec succès. Il sera publié après modération.',
            'review' => $this->serializeReview($review)
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/{id}/response', name: 'owner_response', methods: ['POST'])]
    public function ownerResponse(int $id, Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $review = $this->reviewRepository->find($id);
        if (!$review) {
            return $this->json(['message' => 'Avis non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérifier que l'utilisateur est le propriétaire de la propriété
        if ($review->getProperty()->getOwner()?->getId() !== $user->getId()) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $payload = $request->toArray();
        $response = trim($payload['response'] ?? '');

        if (empty($response)) {
            return $this->json(['message' => 'La réponse ne peut pas être vide'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $review->setOwnerResponse($response);
        $this->em->flush();

        return $this->json([
            'message' => 'Réponse ajoutée avec succès',
            'review' => $this->serializeReview($review)
        ]);
    }

    #[Route('/{id}/approve', name: 'approve', methods: ['PATCH'])]
    public function approve(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $review = $this->reviewRepository->find($id);
        if (!$review) {
            return $this->json(['message' => 'Avis non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }

        $review->setApproved(true);
        $this->em->flush();

        return $this->json([
            'message' => 'Avis approuvé avec succès',
            'review' => $this->serializeReview($review)
        ]);
    }

    private function serializeReview(Review $review): array
    {
        return [
            'id' => $review->getId(),
            'propertyId' => $review->getProperty()->getId(),
            'tenant' => [
                'id' => $review->getTenant()->getId(),
                'firstName' => $review->getTenant()->getFirstName(),
                'lastName' => $review->getTenant()->getLastName(),
                'photo' => $review->getTenant()->getPhoto(),
            ],
            'rating' => (float)$review->getRating(),
            'cleanlinessRating' => (float)$review->getCleanlinessRating(),
            'locationRating' => (float)$review->getLocationRating(),
            'valueRating' => (float)$review->getValueRating(),
            'comment' => $review->getComment(),
            'photos' => $review->getPhotos() ?? [],
            'ownerResponse' => $review->getOwnerResponse(),
            'ownerResponseDate' => $review->getOwnerResponseDate()?->format('Y-m-d H:i:s'),
            'approved' => $review->isApproved(),
            'createdAt' => $review->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}

