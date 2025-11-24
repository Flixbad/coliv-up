<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/notifications', name: 'api_notifications_')]
final class NotificationController extends AbstractController
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository,
        private readonly EntityManagerInterface $em,
        private readonly EmailService $emailService
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $read = $request->query->get('read');
        $readFilter = $read === null ? null : ($read === 'true');

        $notifications = $this->notificationRepository->findByUser($user, $readFilter, 50);
        
        $data = [];
        foreach ($notifications as $notification) {
            $propertyData = null;
            if ($notification->getProperty()) {
                $property = $notification->getProperty();
                $propertyData = [
                    'id' => $property->getId(),
                    'name' => $property->getName(),
                    'slug' => $property->getSlug(),
                ];
            }

            $data[] = [
                'id' => $notification->getId(),
                'title' => $notification->getTitle(),
                'message' => $notification->getMessage(),
                'type' => $notification->getType(),
                'read' => $notification->isRead(),
                'link' => $notification->getLink(),
                'property' => $propertyData,
                'createdAt' => $notification->getCreatedAt()?->format('c'),
            ];
        }

        return $this->json($data, context: ['groups' => ['notification:read']]);
    }

    #[Route('/unread-count', name: 'unread_count', methods: ['GET'])]
    public function unreadCount(#[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['count' => 0]);
        }

        $count = $this->notificationRepository->countUnreadByUser($user);
        return $this->json(['count' => $count]);
    }

    #[Route('/{id}/read', name: 'mark_read', methods: ['PATCH'])]
    public function markRead(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $notification = $this->notificationRepository->find($id);
        
        if (!$notification || $notification->getUser() !== $user) {
            return $this->json(['message' => 'Notification non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $notification->setRead(true);
        $this->em->flush();

        return $this->json(['message' => 'Notification marquée comme lue']);
    }

    #[Route('/read-all', name: 'mark_all_read', methods: ['PATCH'])]
    public function markAllRead(#[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $notifications = $this->notificationRepository->findByUser($user, false);
        
        foreach ($notifications as $notification) {
            $notification->setRead(true);
        }
        
        $this->em->flush();

        return $this->json(['message' => 'Toutes les notifications ont été marquées comme lues']);
    }
}

