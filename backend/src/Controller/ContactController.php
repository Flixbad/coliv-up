<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/contact', name: 'api_contact_')]
final class ContactController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'send', methods: ['POST'])]
    public function send(Request $request): JsonResponse
    {
        $payload = $request->toArray();

        $requiredFields = ['name', 'email', 'subject', 'message'];
        foreach ($requiredFields as $field) {
            if (!isset($payload[$field]) || empty(trim($payload[$field]))) {
                return $this->json([
                    'message' => "Le champ '$field' est requis.",
                    'success' => false
                ], JsonResponse::HTTP_BAD_REQUEST);
            }
        }

        $email = trim($payload['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json([
                'message' => 'Adresse email invalide.',
                'success' => false
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $contactMessage = new ContactMessage();
        $contactMessage
            ->setName(trim($payload['name']))
            ->setEmail($email)
            ->setSubject(trim($payload['subject']))
            ->setMessage(trim($payload['message']))
            ->setRead(false);

        $errors = $this->validator->validate($contactMessage);
        if (count($errors) > 0) {
            return $this->json([
                'message' => 'Erreur de validation: ' . (string) $errors,
                'success' => false
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->persist($contactMessage);
        $this->em->flush();

        return $this->json([
            'message' => 'Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.',
            'success' => true
        ], JsonResponse::HTTP_CREATED);
    }
}

