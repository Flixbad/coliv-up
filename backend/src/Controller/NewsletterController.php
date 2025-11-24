<?php

namespace App\Controller;

use App\Entity\Newsletter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/newsletter', name: 'api_newsletter_')]
final class NewsletterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator
    ) {
    }

    #[Route('/subscribe', name: 'subscribe', methods: ['POST'])]
    public function subscribe(Request $request): JsonResponse
    {
        $payload = $request->toArray();
        $email = $payload['email'] ?? null;

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json([
                'message' => 'Adresse email invalide.'
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Vérifier si l'email est déjà inscrit
        $existing = $this->em->getRepository(Newsletter::class)->findOneBy(['email' => $email]);
        
        if ($existing) {
            if ($existing->isActive()) {
                return $this->json([
                    'message' => 'Vous êtes déjà inscrit à notre newsletter.',
                    'subscribed' => true
                ], JsonResponse::HTTP_OK);
            } else {
                // Réactiver l'inscription
                $existing->setActive(true);
                $this->em->flush();
                
                return $this->json([
                    'message' => 'Votre inscription à la newsletter a été réactivée.',
                    'subscribed' => true
                ], JsonResponse::HTTP_OK);
            }
        }

        // Créer une nouvelle inscription
        $newsletter = new Newsletter();
        $newsletter->setEmail($email);
        $newsletter->setActive(true);

        $errors = $this->validator->validate($newsletter);
        if (count($errors) > 0) {
            return $this->json([
                'message' => 'Erreur de validation: ' . (string) $errors
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->persist($newsletter);
        $this->em->flush();

        return $this->json([
            'message' => 'Merci ! Vous êtes maintenant abonné à notre newsletter.',
            'subscribed' => true
        ], JsonResponse::HTTP_CREATED);
    }
}

