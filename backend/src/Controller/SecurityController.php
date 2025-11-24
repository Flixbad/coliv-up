<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/auth')]
final class SecurityController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly EmailService $emailService,
    ) {
    }

    #[Route('/register', name: 'api_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $payload = $request->toArray();

        if (!isset($payload['email'], $payload['password'], $payload['firstName'], $payload['lastName'])) {
            return $this->json(['message' => 'Champs manquants.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($this->em->getRepository(User::class)->findOneBy(['email' => $payload['email']])) {
            return $this->json(['message' => 'Un compte existe déjà avec cet email.'], JsonResponse::HTTP_CONFLICT);
        }

        $user = (new User())
            ->setEmail($payload['email'])
            ->setFirstName($payload['firstName'])
            ->setLastName($payload['lastName'])
            ->setRoles(['ROLE_USER']);

        $user->setPassword($this->passwordHasher->hashPassword($user, $payload['password']));

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->persist($user);
        $this->em->flush();

        // Envoyer l'email de bienvenue
        try {
            $this->emailService->sendWelcomeEmail($user);
        } catch (\Exception $e) {
            // Log l'erreur mais ne pas bloquer l'inscription
            error_log('Erreur lors de l\'envoi de l\'email de bienvenue: ' . $e->getMessage());
        }

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/me', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] ?User $user = null): JsonResponse
    {
        if (null === $user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'phone' => $user->getPhone(),
            'photo' => $user->getPhoto(),
            'roles' => $user->getRoles(),
        ]);
    }

    #[Route('/me', name: 'api_update_me', methods: ['PATCH', 'PUT'])]
    public function updateMe(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (null === $user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $payload = $request->toArray();

        if (isset($payload['firstName'])) {
            $user->setFirstName($payload['firstName']);
        }
        if (isset($payload['lastName'])) {
            $user->setLastName($payload['lastName']);
        }
        if (isset($payload['phone'])) {
            $user->setPhone($payload['phone']);
        }
        if (isset($payload['photo'])) {
            $user->setPhoto($payload['photo']);
        }
        if (isset($payload['password']) && !empty($payload['password'])) {
            $user->setPassword($this->passwordHasher->hashPassword($user, $payload['password']));
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            return $this->json(['message' => (string) $errors], JsonResponse::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'phone' => $user->getPhone(),
            'photo' => $user->getPhoto(),
            'roles' => $user->getRoles(),
        ]);
    }
}

