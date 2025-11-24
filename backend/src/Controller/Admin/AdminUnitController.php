<?php

namespace App\Controller\Admin;

use App\Entity\Property;
use App\Entity\Unit;
use App\Repository\PropertyRepository;
use App\Repository\UnitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/admin/units', name: 'api_admin_units_')]
final class AdminUnitController extends AbstractController
{
    public function __construct(
        private readonly UnitRepository $units,
        private readonly PropertyRepository $properties,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $propertyId = $request->query->get('propertyId');
        if ($propertyId) {
            $units = $this->units->findBy(['property' => $propertyId]);
        } else {
            $units = $this->units->findAll();
        }

        return $this->json($units, context: ['groups' => ['unit:read']]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $unit = $this->units->find($id);
        if (!$unit) {
            return $this->json(['message' => 'Unit not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json($unit, context: ['groups' => ['unit:read']]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = $request->toArray();

        if (!isset($data['propertyId'])) {
            return $this->json(['message' => 'propertyId is required'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $property = $this->properties->find($data['propertyId']);
        if (!$property) {
            return $this->json(['message' => 'Property not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $unit = new Unit();
        $unit
            ->setProperty($property)
            ->setLabel($data['label'] ?? '')
            ->setFloorArea((float) ($data['floorArea'] ?? 0.0))
            ->setBedrooms((int) ($data['bedrooms'] ?? 1))
            ->setBathrooms((int) ($data['bathrooms'] ?? 1))
            ->setMonthlyRent($data['monthlyRent'] ?? '0.00')
            ->setStatus($data['status'] ?? 'available')
            ->setPhotos($data['photos'] ?? []);

        $errors = $this->validator->validate($unit);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->persist($unit);
        $this->em->flush();

        return $this->json($unit, JsonResponse::HTTP_CREATED, context: ['groups' => ['unit:read']]);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $unit = $this->units->find($id);
        if (!$unit) {
            return $this->json(['message' => 'Unit not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();

        if (isset($data['label'])) {
            $unit->setLabel($data['label']);
        }
        if (isset($data['floorArea'])) {
            $unit->setFloorArea((float) $data['floorArea']);
        }
        if (isset($data['bedrooms'])) {
            $unit->setBedrooms((int) $data['bedrooms']);
        }
        if (isset($data['bathrooms'])) {
            $unit->setBathrooms((int) $data['bathrooms']);
        }
        if (isset($data['monthlyRent'])) {
            $unit->setMonthlyRent($data['monthlyRent']);
        }
        if (isset($data['status'])) {
            $unit->setStatus($data['status']);
        }
        if (isset($data['photos'])) {
            $unit->setPhotos($data['photos']);
        }
        if (isset($data['propertyId'])) {
            $property = $this->properties->find($data['propertyId']);
            if (!$property) {
                return $this->json(['message' => 'Property not found'], JsonResponse::HTTP_NOT_FOUND);
            }
            $unit->setProperty($property);
        }

        $errors = $this->validator->validate($unit);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json($unit, context: ['groups' => ['unit:read']]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $unit = $this->units->find($id);
        if (!$unit) {
            return $this->json(['message' => 'Unit not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($unit);
        $this->em->flush();

        return $this->json(['message' => 'Unit deleted'], JsonResponse::HTTP_NO_CONTENT);
    }
}

