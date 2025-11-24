<?php

namespace App\Controller\Proprietaire;

use App\Entity\Property;
use App\Entity\Unit;
use App\Entity\User;
use App\Repository\PropertyRepository;
use App\Service\GeocodingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/proprietaire/properties')]
final class ProprietairePropertyController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PropertyRepository $propertyRepository,
        private readonly ValidatorInterface $validator,
        private readonly GeocodingService $geocodingService
    ) {
    }

    #[Route('', name: 'api_proprietaire_properties_list', methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $properties = $this->propertyRepository->findBy(['owner' => $user]);

        return $this->json($properties, JsonResponse::HTTP_OK, [], ['groups' => ['property:read']]);
    }

    #[Route('/{id}', name: 'api_proprietaire_properties_show', methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $property = $this->propertyRepository->findOneBy(['id' => $id, 'owner' => $user]);

        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json($property, JsonResponse::HTTP_OK, [], ['groups' => ['property:read']]);
    }

    #[Route('', name: 'api_proprietaire_properties_create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $payload = $request->toArray();

        if (!isset($payload['name'], $payload['description'], $payload['address'], $payload['city'], $payload['country'])) {
            return $this->json(['message' => 'Champs manquants'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $address = $payload['address'];
        $city = $payload['city'];
        $country = $payload['country'];
        
        $property = (new Property())
            ->setName($payload['name'])
            ->setSlug(strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $payload['name']))))
            ->setDescription($payload['description'])
            ->setAddress($address)
            ->setCity($city)
            ->setCountry($country)
            ->setMaxOccupancy($payload['maxOccupancy'] ?? 1)
            ->setAmenities($payload['amenities'] ?? [])
            ->setPhotos($payload['photos'] ?? [])
            ->setOwner($user);

        // Si latitude/longitude sont fournis, les utiliser
        if (isset($payload['latitude']) && isset($payload['longitude'])) {
            $property->setLatitude((float) $payload['latitude']);
            $property->setLongitude((float) $payload['longitude']);
        } else {
            // Sinon, géocoder automatiquement l'adresse
            $coordinates = $this->geocodingService->geocodeAddress($address, $city, $country);
            if ($coordinates) {
                $property->setLatitude($coordinates['latitude']);
                $property->setLongitude($coordinates['longitude']);
            }
        }

        $errors = $this->validator->validate($property);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->persist($property);

        // Créer automatiquement des unités si demandé
        $unitsCount = (int) ($payload['unitsCount'] ?? 0);
        if ($unitsCount > 0) {
            for ($i = 1; $i <= $unitsCount; $i++) {
                $unit = new Unit();
                $unit
                    ->setProperty($property)
                    ->setLabel($payload['unitLabelPrefix'] ?? 'Unité ' . $i)
                    ->setFloorArea((float) ($payload['defaultFloorArea'] ?? 25.0))
                    ->setBedrooms((int) ($payload['defaultBedrooms'] ?? 1))
                    ->setBathrooms((int) ($payload['defaultBathrooms'] ?? 1))
                    ->setMonthlyRent($payload['defaultMonthlyRent'] ?? '1000.00')
                    ->setStatus('available')
                    ->setPhotos($payload['unitPhotos'] ?? []);
                
                $this->em->persist($unit);
            }
        }

        $this->em->flush();

        return $this->json($property, JsonResponse::HTTP_CREATED, [], ['groups' => ['property:read']]);
    }

    #[Route('/{id}', name: 'api_proprietaire_properties_update', methods: ['PATCH'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $property = $this->propertyRepository->findOneBy(['id' => $id, 'owner' => $user]);

        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $payload = $request->toArray();

        if (isset($payload['name'])) {
            $property->setName($payload['name']);
            $property->setSlug(strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $payload['name']))));
        }
        if (isset($payload['description'])) {
            $property->setDescription($payload['description']);
        }
        if (isset($payload['address'])) {
            $property->setAddress($payload['address']);
        }
        if (isset($payload['city'])) {
            $property->setCity($payload['city']);
        }
        if (isset($payload['country'])) {
            $property->setCountry($payload['country']);
        }
        if (isset($payload['maxOccupancy'])) {
            $property->setMaxOccupancy($payload['maxOccupancy']);
        }
        if (isset($payload['amenities'])) {
            $property->setAmenities($payload['amenities']);
        }
        if (isset($payload['photos'])) {
            $property->setPhotos($payload['photos']);
        }
        if (isset($payload['latitude'])) {
            $property->setLatitude($payload['latitude']);
        }
        if (isset($payload['longitude'])) {
            $property->setLongitude($payload['longitude']);
        }

        $errors = $this->validator->validate($property);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json($property, JsonResponse::HTTP_OK, [], ['groups' => ['property:read']]);
    }

    #[Route('/{id}', name: 'api_proprietaire_properties_delete', methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user || !in_array('ROLE_PROPRIETAIRE', $user->getRoles(), true)) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $property = $this->propertyRepository->findOneBy(['id' => $id, 'owner' => $user]);

        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($property);
        $this->em->flush();

        return $this->json(null, JsonResponse::HTTP_NO_CONTENT);
    }
}

