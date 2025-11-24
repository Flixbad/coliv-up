<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use App\Repository\ConversationRepository;
use App\Repository\MessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/messaging', name: 'api_messaging_')]
final class MessagingController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ConversationRepository $conversationRepository,
        private readonly MessageRepository $messageRepository
    ) {
    }

    #[Route('/conversations', name: 'conversations', methods: ['GET'])]
    public function listConversations(#[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $conversations = $this->conversationRepository->findByUser($user);
        
        $data = [];
        foreach ($conversations as $conversation) {
            $otherParticipant = $conversation->getOtherParticipant($user);
            $lastMessage = $conversation->getLastMessage();
            $unreadCount = $conversation->getUnreadCount($user);

            $data[] = [
                'id' => $conversation->getId(),
                'otherParticipant' => [
                    'id' => $otherParticipant->getId(),
                    'firstName' => $otherParticipant->getFirstName(),
                    'lastName' => $otherParticipant->getLastName(),
                    'email' => $otherParticipant->getEmail(),
                    'photo' => $otherParticipant->getPhoto(),
                ],
                'property' => $conversation->getProperty() ? [
                    'id' => $conversation->getProperty()->getId(),
                    'name' => $conversation->getProperty()->getName(),
                ] : null,
                'lastMessage' => $lastMessage ? [
                    'id' => $lastMessage->getId(),
                    'content' => $lastMessage->getContent(),
                    'createdAt' => $lastMessage->getCreatedAt()->format('Y-m-d H:i:s'),
                    'senderId' => $lastMessage->getSender()->getId(),
                ] : null,
                'unreadCount' => $unreadCount,
                'updatedAt' => $conversation->getUpdatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return $this->json($data);
    }

    #[Route('/conversations/{id}', name: 'conversation', methods: ['GET'])]
    public function getConversation(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        try {
            // Charger la conversation avec les messages et les relations
            $conversation = $this->conversationRepository->createQueryBuilder('c')
                ->leftJoin('c.messages', 'm')->addSelect('m')
                ->leftJoin('m.sender', 's')->addSelect('s')
                ->leftJoin('c.participant1', 'p1')->addSelect('p1')
                ->leftJoin('c.participant2', 'p2')->addSelect('p2')
                ->leftJoin('c.property', 'prop')->addSelect('prop')
                ->where('c.id = :id')
                ->setParameter('id', $id)
                ->getQuery()
                ->getOneOrNullResult();
            
            if (!$conversation) {
                return $this->json(['message' => 'Conversation non trouvée'], JsonResponse::HTTP_NOT_FOUND);
            }

            if ($conversation->getParticipant1()->getId() !== $user->getId() 
                && $conversation->getParticipant2()->getId() !== $user->getId()) {
                return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
            }

            $otherParticipant = $conversation->getOtherParticipant($user);
            $messages = [];
            
            foreach ($conversation->getMessages() as $message) {
                $messages[] = [
                    'id' => $message->getId(),
                    'content' => $message->getContent(),
                    'sender' => [
                        'id' => $message->getSender()->getId(),
                        'firstName' => $message->getSender()->getFirstName(),
                        'lastName' => $message->getSender()->getLastName(),
                        'photo' => $message->getSender()->getPhoto(),
                    ],
                    'read' => $message->isRead(),
                    'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
                ];
            }

            // Marquer les messages comme lus
            try {
                $this->messageRepository->markAsRead($conversation->getId(), $user->getId());
                $this->em->flush();
            } catch (\Exception $e) {
                // Log l'erreur mais continue
                error_log('Erreur lors du marquage des messages comme lus: ' . $e->getMessage());
            }

            return $this->json([
                'id' => $conversation->getId(),
                'otherParticipant' => [
                    'id' => $otherParticipant->getId(),
                    'firstName' => $otherParticipant->getFirstName(),
                    'lastName' => $otherParticipant->getLastName(),
                    'email' => $otherParticipant->getEmail(),
                    'photo' => $otherParticipant->getPhoto(),
                ],
                'property' => $conversation->getProperty() ? [
                    'id' => $conversation->getProperty()->getId(),
                    'name' => $conversation->getProperty()->getName(),
                ] : null,
                'lastMessage' => $conversation->getLastMessage() ? [
                    'id' => $conversation->getLastMessage()->getId(),
                    'content' => $conversation->getLastMessage()->getContent(),
                    'createdAt' => $conversation->getLastMessage()->getCreatedAt()->format('Y-m-d H:i:s'),
                    'senderId' => $conversation->getLastMessage()->getSender()->getId(),
                ] : null,
                'unreadCount' => $conversation->getUnreadCount($user),
                'updatedAt' => $conversation->getUpdatedAt()->format('Y-m-d H:i:s'),
                'messages' => $messages,
            ]);
        } catch (\Exception $e) {
            error_log('Erreur lors du chargement de la conversation: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            return $this->json([
                'message' => 'Erreur lors du chargement de la conversation',
                'error' => $e->getMessage()
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/conversations', name: 'create_conversation', methods: ['POST'])]
    public function createConversation(Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $payload = $request->toArray();
        $recipientId = $payload['recipientId'] ?? null;
        $propertyId = $payload['propertyId'] ?? null;

        if (!$recipientId) {
            return $this->json(['message' => 'Destinataire requis'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $recipient = $this->em->getRepository(User::class)->find($recipientId);
        if (!$recipient) {
            return $this->json(['message' => 'Destinataire non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }

        if ($recipient->getId() === $user->getId()) {
            return $this->json(['message' => 'Vous ne pouvez pas créer une conversation avec vous-même'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $property = null;
        if ($propertyId) {
            $property = $this->em->getRepository(\App\Entity\Property::class)->find($propertyId);
            // Vérifier que le destinataire est bien le propriétaire
            if ($property && $property->getOwner()->getId() !== $recipient->getId()) {
                return $this->json(['message' => 'Le destinataire n\'est pas le propriétaire de cette propriété'], JsonResponse::HTTP_BAD_REQUEST);
            }
        }

        $conversation = $this->conversationRepository->findOrCreate($user, $recipient, $property);
        
        if (!$conversation->getId()) {
            $this->em->persist($conversation);
            $this->em->flush();
        }

        return $this->json([
            'id' => $conversation->getId(),
            'message' => 'Conversation créée ou trouvée'
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/conversations/by-property/{propertyId}', name: 'create_by_property', methods: ['POST'])]
    public function createConversationByProperty(int $propertyId, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $property = $this->em->getRepository(\App\Entity\Property::class)->find($propertyId);
        if (!$property) {
            return $this->json(['message' => 'Propriété non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $owner = $property->getOwner();
        if (!$owner) {
            return $this->json(['message' => 'Cette propriété n\'a pas de propriétaire'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($owner->getId() === $user->getId()) {
            return $this->json(['message' => 'Vous êtes le propriétaire de cette propriété'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $conversation = $this->conversationRepository->findOrCreate($user, $owner, $property);
        
        if (!$conversation->getId()) {
            $this->em->persist($conversation);
            $this->em->flush();
        }

        return $this->json([
            'id' => $conversation->getId(),
            'message' => 'Conversation créée ou trouvée'
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/conversations/{id}/messages', name: 'send_message', methods: ['POST'])]
    public function sendMessage(int $id, Request $request, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        // Charger la conversation avec les participants
        $conversation = $this->conversationRepository->createQueryBuilder('c')
            ->leftJoin('c.participant1', 'p1')->addSelect('p1')
            ->leftJoin('c.participant2', 'p2')->addSelect('p2')
            ->where('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
        
        if (!$conversation) {
            return $this->json(['message' => 'Conversation non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérifier que les participants sont bien chargés
        $participant1 = $conversation->getParticipant1();
        $participant2 = $conversation->getParticipant2();
        
        if (!$participant1 || !$participant2) {
            return $this->json(['message' => 'Conversation invalide'], JsonResponse::HTTP_BAD_REQUEST);
        }
        
        if ($participant1->getId() !== $user->getId() 
            && $participant2->getId() !== $user->getId()) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        $payload = $request->toArray();
        $content = trim($payload['content'] ?? '');

        if (empty($content)) {
            return $this->json(['message' => 'Le message ne peut pas être vide'], JsonResponse::HTTP_BAD_REQUEST);
        }

        try {
            $message = new Message();
            $message
                ->setSender($user)
                ->setConversation($conversation)
                ->setContent($content)
                ->setRead(false);

            // Le trait TimestampableTrait initialise createdAt dans PrePersist
            // Mais on s'assure qu'il est bien initialisé avant le flush
            $this->em->persist($message);
            
            // Flush pour déclencher PrePersist et obtenir l'ID
            $this->em->flush();

            // Créer une notification pour le destinataire (optionnel, ne pas bloquer si ça échoue)
            try {
                $recipient = $conversation->getOtherParticipant($user);
                if ($recipient) {
                    $notification = new \App\Entity\Notification();
                    $notification
                        ->setUser($recipient)
                        ->setTitle('Nouveau message')
                        ->setMessage($user->getFirstName() . ' ' . $user->getLastName() . ' vous a envoyé un message')
                        ->setType('info')
                        ->setRead(false)
                        ->setLink('/messaging/' . $conversation->getId());

                    $this->em->persist($notification);
                    $this->em->flush();
                    // L'email sera envoyé automatiquement via NotificationSubscriber
                }
            } catch (\Exception $e) {
                // Log l'erreur mais continue
                error_log('Erreur lors de la création de la notification: ' . $e->getMessage());
            }

            // Récupérer le createdAt (initialisé par le trait PrePersist)
            // Le trait initialise createdAt dans PrePersist, donc il devrait être disponible après flush
            try {
                $createdAt = $message->getCreatedAt();
                $createdAtFormatted = $createdAt ? $createdAt->format('Y-m-d H:i:s') : (new \DateTimeImmutable())->format('Y-m-d H:i:s');
            } catch (\Exception $e) {
                error_log('Erreur lors de la récupération de createdAt: ' . $e->getMessage());
                $createdAtFormatted = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
            }
            
            return $this->json([
                'id' => $message->getId(),
                'content' => $message->getContent(),
                'sender' => [
                    'id' => $message->getSender()->getId(),
                    'firstName' => $message->getSender()->getFirstName(),
                    'lastName' => $message->getSender()->getLastName(),
                    'photo' => $message->getSender()->getPhoto(),
                ],
                'read' => $message->isRead(),
                'createdAt' => $createdAtFormatted,
            ], JsonResponse::HTTP_CREATED);
        } catch (\Exception $e) {
            error_log('Erreur lors de l\'envoi du message: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            return $this->json([
                'message' => 'Erreur lors de l\'envoi du message',
                'error' => $e->getMessage()
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/conversations/{id}', name: 'delete_conversation', methods: ['DELETE'])]
    public function deleteConversation(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $conversation = $this->conversationRepository->find($id);
        
        if (!$conversation) {
            return $this->json(['message' => 'Conversation non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        if ($conversation->getParticipant1()->getId() !== $user->getId() 
            && $conversation->getParticipant2()->getId() !== $user->getId()) {
            return $this->json(['message' => 'Accès refusé'], JsonResponse::HTTP_FORBIDDEN);
        }

        // Supprimer la conversation (les messages seront supprimés en cascade)
        $this->em->remove($conversation);
        $this->em->flush();

        return $this->json(['message' => 'Conversation supprimée avec succès']);
    }

    #[Route('/conversations/{id}/read', name: 'mark_read', methods: ['PATCH'])]
    public function markAsRead(int $id, #[CurrentUser] ?User $user = null): JsonResponse
    {
        if (!$user) {
            return $this->json(['message' => 'Non authentifié'], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $conversation = $this->conversationRepository->find($id);
        
        if (!$conversation) {
            return $this->json(['message' => 'Conversation non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->messageRepository->markAsRead($conversation->getId(), $user->getId());
        $this->em->flush();

        return $this->json(['message' => 'Messages marqués comme lus']);
    }
}

