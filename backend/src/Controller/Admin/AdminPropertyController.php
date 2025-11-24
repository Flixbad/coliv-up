<?php

namespace App\Controller\Admin;

use App\Entity\Property;
use App\Entity\Unit;
use App\Repository\PropertyRepository;
use App\Service\GeocodingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/admin/properties', name: 'api_admin_properties_')]
final class AdminPropertyController extends AbstractController
{
    public function __construct(
        private readonly PropertyRepository $properties,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly GeocodingService $geocodingService
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json(
            $this->properties->findAll(),
            context: ['groups' => ['property:read']]
        );
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $property = $this->properties->find($id);
        if (!$property) {
            return $this->json(['message' => 'Property not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json($property, context: ['groups' => ['property:read']]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = $request->toArray();
        $property = new Property();
        $name = $data['name'] ?? '';
        $address = $data['address'] ?? '';
        $city = $data['city'] ?? '';
        $country = $data['country'] ?? '';
        
        $property
            ->setName($name)
            ->setSlug(strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name))))
            ->setDescription($data['description'] ?? '')
            ->setAddress($address)
            ->setCity($city)
            ->setCountry($country)
            ->setMaxOccupancy((int) ($data['maxOccupancy'] ?? 0))
            ->setAmenities($data['amenities'] ?? [])
            ->setPhotos($data['photos'] ?? []);

        // Si latitude/longitude sont fournis, les utiliser
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $property->setLatitude((float) $data['latitude']);
            $property->setLongitude((float) $data['longitude']);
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
        $unitsCount = (int) ($data['unitsCount'] ?? 0);
        if ($unitsCount > 0) {
            for ($i = 1; $i <= $unitsCount; $i++) {
                $unit = new Unit();
                $unit
                    ->setProperty($property)
                    ->setLabel($data['unitLabelPrefix'] ?? 'Unité ' . $i)
                    ->setFloorArea((float) ($data['defaultFloorArea'] ?? 25.0))
                    ->setBedrooms((int) ($data['defaultBedrooms'] ?? 1))
                    ->setBathrooms((int) ($data['defaultBathrooms'] ?? 1))
                    ->setMonthlyRent($data['defaultMonthlyRent'] ?? '1000.00')
                    ->setStatus('available')
                    ->setPhotos($data['unitPhotos'] ?? []);
                
                $this->em->persist($unit);
            }
        }

        $this->em->flush();

        return $this->json($property, JsonResponse::HTTP_CREATED, context: ['groups' => ['property:read']]);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $property = $this->properties->find($id);
        if (!$property) {
            return $this->json(['message' => 'Property not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();

        if (isset($data['name'])) {
            $property->setName($data['name']);
        }
        if (isset($data['description'])) {
            $property->setDescription($data['description']);
        }
        if (isset($data['address'])) {
            $property->setAddress($data['address']);
        }
        if (isset($data['city'])) {
            $property->setCity($data['city']);
        }
        if (isset($data['country'])) {
            $property->setCountry($data['country']);
        }
        if (isset($data['maxOccupancy'])) {
            $property->setMaxOccupancy((int) $data['maxOccupancy']);
        }
        if (isset($data['amenities'])) {
            $property->setAmenities($data['amenities']);
        }
        if (isset($data['photos'])) {
            $property->setPhotos($data['photos']);
        }
        if (isset($data['latitude'])) {
            $property->setLatitude((float) $data['latitude']);
        }
        if (isset($data['longitude'])) {
            $property->setLongitude((float) $data['longitude']);
        }

        $errors = $this->validator->validate($property);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json($property, context: ['groups' => ['property:read']]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $property = $this->properties->find($id);
        if (!$property) {
            return $this->json(['message' => 'Property not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($property);
        $this->em->flush();

        return $this->json(['message' => 'Property deleted'], JsonResponse::HTTP_NO_CONTENT);
    }
}

