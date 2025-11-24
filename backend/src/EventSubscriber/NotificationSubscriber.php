<?php

namespace App\EventSubscriber;

use App\Entity\Notification;
use App\Service\EmailService;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;

class NotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EmailService $emailService
    ) {
    }

    public function getSubscribedEvents(): array
    {
        return [
            Events::postPersist,
        ];
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();

        // Envoyer un email uniquement pour les nouvelles notifications
        if ($entity instanceof Notification) {
            $user = $entity->getUser();
            if ($user && $user->getEmail()) {
                try {
                    $this->emailService->sendNotificationEmail($user, $entity);
                } catch (\Exception $e) {
                    // Log l'erreur mais ne pas bloquer l'application
                    error_log('Erreur lors de l\'envoi de l\'email de notification: ' . $e->getMessage());
                }
            }
        }
    }
}

